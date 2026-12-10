<?php
// El corazón de Mercado en juego: reparte el mercado entre las empresas y calcula su dinero.
//
// Cada ronda:
//   1. Mercado total = MERCADO_BASE × demanda del evento (10.000 unidades sin evento).
//   2. ATRACTIVO de cada empresa = (50 / precio) ^ elasticidad
//                                  × e^(peso_marca × marca + peso_innovación × innovación
//                                       + peso_distribución × distribución + peso_barrera × barrera)
//      Precio más bajo y más activos = más atractivo. El evento cambia cuánto pesa cada cosa.
//   3. CUOTA = atractivo de la empresa / suma de atractivos. Las unidades se reparten así.
//   4. DINERO:
//        coste por unidad = (18 × materiales + 12 × salarios) × (1 − 5 % por nivel de eficiencia)
//        resultado = ingresos − coste de lo vendido − 10.000 fijos − inversiones
//                    − 800 × nivel de distribución − intereses (deuda × tipo)
//        impuesto  = 25 % del resultado si es positivo
//        caja      = caja + préstamo + beneficio  (en la última ronda se devuelve toda la deuda)
//   5. Caja negativa = QUIEBRA: la empresa deja de competir.
class SimuladorMercado
{
    // Si el reloj de la ronda ha llegado a 0, la cierra. Se llama al cargar cualquier pantalla del juego.
    public static function comprobarTiempo(Almacen $almacen)
    {
        $partida = $almacen->leer();
        if ($partida && $partida->tiempoAgotado()) {
            $almacen->modificar(function ($partida) {
                if ($partida && $partida->tiempoAgotado()) {
                    self::cerrarRonda($partida);
                }
            });
        }
    }

    // Cierra la ronda en curso: calcula, escribe informes y noticias y pasa a la siguiente
    public static function cerrarRonda(PartidaMercado $partida)
    {
        if (!$partida->estaJugando()) {
            return;
        }
        // Quien no ha confirmado mantiene su precio, pero no invierte ni pide préstamo
        $sinConfirmar = [];
        foreach ($partida->getEmpresasActivas() as $codigo => $empresa) {
            $decision = $partida->getDecision($codigo);
            if (!$decision->isConfirmada()) {
                $decision->reiniciar();
                $sinConfirmar[] = $codigo;
            }
        }

        $evento = $partida->getEventoPendiente();
        $resultado = self::calcular($partida, $evento);
        $resultado['sinConfirmar'] = $sinConfirmar;

        // Aplicar el resultado a cada empresa
        foreach ($resultado['empresas'] as $codigo => $r) {
            $empresa = $partida->getEmpresa($codigo);
            $decision = $partida->getDecision($codigo);
            $empresa->setCuotaAnterior($empresa->getCuota());
            $empresa->setCajaAnterior($empresa->getCaja());
            $empresa->setPrecio($r['precio']);
            $empresa->setCuota($r['cuota']);
            $empresa->setUnidades($r['unidades']);
            $empresa->setBeneficio($r['beneficio']);
            $empresa->setCaja($r['caja']);
            $empresa->setDeuda($r['deuda']);
            $empresa->setActiva($r['activa']);
            foreach (ACTIVOS as $activo => $datos) {
                $niveles = $decision->getInversionEuros($activo) / EUROS_POR_NIVEL;
                if ($niveles > 0) {
                    $empresa->anadirPendiente($activo, $niveles, $partida->getRonda() + $datos['madura']);
                }
            }
        }
        // Las empresas que ya habían quebrado se quedan sin cuota
        foreach ($partida->getEmpresas() as $codigo => $empresa) {
            if (!isset($resultado['empresas'][$codigo])) {
                $empresa->setCuotaAnterior($empresa->getCuota());
                $empresa->setCuota(0);
                $empresa->setUnidades(0);
            }
        }

        $cronista = new CronistaMercado($partida, $resultado, $evento);
        $informes = [];
        foreach ($resultado['empresas'] as $codigo => $r) {
            $informes[$codigo] = $cronista->informe($codigo);
            $partida->getEmpresa($codigo)->setInforme($informes[$codigo]);
        }
        $noticias = $cronista->noticias();

        $entrada = [
            'ronda' => $partida->getRonda(),
            'evento' => $evento ? $evento->getCodigo() : null,
            'demanda' => $resultado['demanda'],
            'empresas' => $resultado['empresas'],
            'informes' => $informes,
            'noticias' => array_map(fn($n) => $n->toArray(), $noticias),
        ];
        $partida->anadirAlHistorial($entrada);

        if ($partida->esUltimaRonda() || !$partida->getEmpresasActivas()) {
            $partida->setEstado(PartidaMercado::TERMINADA);
        } else {
            $partida->avanzarRonda();
        }
    }

    // Hace los cálculos de la ronda SIN modificar la partida
    public static function calcular(PartidaMercado $partida, $evento)
    {
        $p = EventoMercado::parametros($evento);
        $demanda = (int) round(MERCADO_BASE * $p['demanda']);
        $activas = $partida->getEmpresasActivas();

        // ---- Atractivo y cuota ----
        $atractivo = [];
        foreach ($activas as $codigo => $empresa) {
            $precio = $partida->getDecision($codigo)->getPrecio();
            $suma = 0;
            foreach (ACTIVOS as $activo => $datos) {
                if ($datos['peso']) {
                    $suma += $p[$datos['peso']] * $empresa->getActivo($activo);
                }
            }
            $atractivo[$codigo] = pow(PRECIO_REFERENCIA / $precio, $p['elasticidad']) * exp($suma);
        }
        $unidades = self::repartir($demanda, $atractivo);

        // ---- Dinero ----
        $empresas = [];
        foreach ($activas as $codigo => $empresa) {
            $decision = $partida->getDecision($codigo);
            $precio = $decision->getPrecio();
            $ahorro = min(AHORRO_MAXIMO, AHORRO_EFICIENCIA * $empresa->getActivo('eficiencia'));
            $costeUnidad = (COSTE_MATERIALES * $p['materiales'] + COSTE_TRABAJO * $p['salarios']) * (1 - $ahorro);

            $prestamo = min($decision->getPrestamoEuros(), $empresa->getPrestamoMaximo() * 1000);
            $deuda = $empresa->getDeuda() + $prestamo;
            $intereses = $deuda * $p['interes'];
            $ingresos = $unidades[$codigo] * $precio;
            $costeVentas = $unidades[$codigo] * $costeUnidad;
            $inversion = $decision->getTotalInversion();
            $distribucion = COSTE_DISTRIBUCION * $empresa->getActivo('distribucion');

            $resultado = $ingresos - $costeVentas - GASTOS_FIJOS - $inversion - $distribucion - $intereses;
            $impuesto = max(0, $resultado) * $p['impuesto'];
            $beneficio = $resultado - $impuesto;

            $caja = $empresa->getCaja() + $prestamo + $beneficio;
            $devuelto = 0;
            if ($partida->esUltimaRonda()) {
                $devuelto = $deuda;     // en la última ronda se devuelve toda la deuda
                $caja -= $deuda;
                $deuda = 0;
            }

            $empresas[$codigo] = [
                'precio' => $precio,
                'unidades' => $unidades[$codigo],
                'cuota' => $demanda > 0 ? $unidades[$codigo] / $demanda * 100 : 0,
                'ingresos' => round($ingresos, 2),
                'costeUnidad' => round($costeUnidad, 2),
                'costeVentas' => round($costeVentas, 2),
                'inversion' => $inversion,
                'distribucion' => $distribucion,
                'intereses' => round($intereses, 2),
                'impuesto' => round($impuesto, 2),
                'beneficio' => round($beneficio, 2),
                'prestamo' => $prestamo,
                'devuelto' => round($devuelto, 2),
                'caja' => round($caja, 2),
                'deuda' => round($deuda, 2),
                'activa' => $caja >= 0,
                'activos' => $empresa->getActivos(),
            ];
        }

        // Medias del mercado (para que el Cronista explique por qué cambian las cuotas)
        $precioMedio = 0;
        $activosMedios = array_fill_keys(array_keys(ACTIVOS), 0);
        foreach ($empresas as $codigo => $r) {
            $precioMedio += $r['precio'] / max(1, count($empresas));
            foreach (ACTIVOS as $activo => $datos) {
                $activosMedios[$activo] += $r['activos'][$activo] / max(1, count($empresas));
            }
        }

        return [
            'parametros' => $p,
            'demanda' => $demanda,
            'precioMedio' => $precioMedio,
            'activosMedios' => $activosMedios,
            'empresas' => $empresas,
        ];
    }

    // Reparte $total unidades según el atractivo, sin decimales y sin que sobre ni falte ninguna
    // (cada una se lleva su parte redondeada hacia abajo y las que sobran van a los decimales más altos)
    private static function repartir($total, $atractivo)
    {
        $suma = array_sum($atractivo);
        $unidades = [];
        $restos = [];
        foreach ($atractivo as $codigo => $valor) {
            $exacto = $suma > 0 ? $total * $valor / $suma : 0;
            $unidades[$codigo] = (int) floor($exacto);
            $restos[$codigo] = $exacto - $unidades[$codigo];
        }
        arsort($restos);
        $faltan = $total - array_sum($unidades);
        foreach (array_keys($restos) as $codigo) {
            if ($faltan <= 0) {
                break;
            }
            $unidades[$codigo]++;
            $faltan--;
        }
        return $unidades;
    }
}
