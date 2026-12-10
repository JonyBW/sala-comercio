<?php
// Convierte los números del SimuladorMercado en frases:
//   - el informe de cada empresa (qué le ha pasado y por qué)
//   - las noticias de la pared
//   - las causas del resumen final
class CronistaMercado
{
    private $partida;
    private $resultado;
    private $evento;
    private $informes;

    public function __construct(PartidaMercado $partida, $resultado, $evento)
    {
        $this->partida = $partida;
        $this->resultado = $resultado;
        $this->evento = $evento;
        $this->informes = [];
    }

    // ---- Informe de una empresa ----
    // Cada línea: icono, texto, tipo (buena/mala/neutra), categoria, valor y origen
    public function informe($c)
    {
        $lineas = [];
        $r = $this->resultado['empresas'][$c];
        $p = $this->resultado['parametros'];
        $empresa = $this->partida->getEmpresa($c);

        // 0. No confirmaron a tiempo
        if (in_array($c, $this->resultado['sinConfirmar'] ?? [], true)) {
            $lineas[] = $this->linea('⏰', 'No confirmasteis a tiempo: se mantuvo vuestro precio, sin invertir ni pedir préstamo.',
                'mala', 'sin_confirmar', 0, null);
        }

        // 1. Evento
        if ($this->evento) {
            $lineas[] = $this->linea($this->evento->getIcono(),
                $this->evento->getNombre() . ': ' . $this->evento->getDescripcion() . ' Favorece ' . $this->evento->getFavorece() . '.',
                'neutra', 'evento', 0, $this->evento->getCodigo());
        }

        // 2. Cuota
        $antes = $empresa->getCuotaAnterior();
        $cambio = $r['cuota'] - $antes;
        $lineas[] = $this->linea($cambio >= 0 ? '📈' : '📉',
            'Tu cuota pasa del ' . $this->num($antes) . ' % al ' . $this->num($r['cuota']) . ' %: vendes '
            . $this->entero($r['unidades']) . ' de las ' . $this->entero($this->resultado['demanda']) . ' unidades del mercado.',
            abs($cambio) < 0.5 ? 'neutra' : ($cambio > 0 ? 'buena' : 'mala'), 'cuota', round($cambio, 2), null);

        // 3. Precio frente a la media
        $media = $this->resultado['precioMedio'];
        $diferencia = $r['precio'] - $media;
        if ($diferencia <= -3) {
            $texto = 'Tu precio (' . $r['precio'] . ' €) es más bajo que la media (' . $this->num($media) . ' €): atraes a quien busca barato.';
            if ($p['elasticidad'] < MERCADO_NORMAL['elasticidad']) {
                $texto .= ' Pero esta ronda el precio importa menos de lo normal.';
            }
            $lineas[] = $this->linea('🏷️', $texto, 'buena', 'precio_bajo', round($diferencia, 1), null);
        } elseif ($diferencia >= 3) {
            $texto = 'Tu precio (' . $r['precio'] . ' €) está por encima de la media (' . $this->num($media) . ' €): pierdes clientes que miran el precio.';
            if ($p['elasticidad'] > MERCADO_NORMAL['elasticidad']) {
                $texto .= ' Y esta ronda el precio importa más que nunca.';
            }
            $lineas[] = $this->linea('🏷️', $texto, 'mala', 'precio_alto', round($diferencia, 1), null);
        }

        // 4. Activos que atraen clientes, frente a la media
        foreach (ACTIVOS as $activo => $datos) {
            if (!$datos['peso']) {
                continue;
            }
            $tuyo = $r['activos'][$activo];
            $mediaActivo = $this->resultado['activosMedios'][$activo];
            $pesaMas = $p[$datos['peso']] > MERCADO_NORMAL[$datos['peso']];
            $nombre = mb_strtolower($datos['nombre']);
            if ($tuyo - $mediaActivo >= 0.5) {
                $lineas[] = $this->linea($datos['icono'],
                    'Tu ' . $nombre . ' (nivel ' . $this->num($tuyo) . ') está por encima de la media: te trae clientes.'
                    . ($pesaMas ? ' Esta ronda vale más de lo normal.' : ''),
                    'buena', 'activo_alto', round($tuyo - $mediaActivo, 1), $activo);
            } elseif ($mediaActivo - $tuyo >= 0.5) {
                $lineas[] = $this->linea($datos['icono'],
                    'Tus rivales tienen más ' . $nombre . ' que tú (media ' . $this->num($mediaActivo) . ', tú ' . $this->num($tuyo) . ').'
                    . ($pesaMas ? ' Y esta ronda vale más de lo normal.' : ''),
                    'mala', 'activo_bajo', round($mediaActivo - $tuyo, 1), $activo);
            }
        }

        // 5. Costes
        $costeNormal = COSTE_MATERIALES + COSTE_TRABAJO;
        if ($p['materiales'] != 1 || $p['salarios'] != 1) {
            $sube = $r['costeUnidad'] > $costeNormal;
            $lineas[] = $this->linea('🏭',
                'Fabricar cada unidad te cuesta ' . $this->num($r['costeUnidad'], 2) . ' € (lo normal son ' . $costeNormal . ' €) por '
                . $this->motivoCostes($p) . '.',
                $sube ? 'mala' : 'buena', 'costes', $r['costeUnidad'], null);
        }
        if ($r['activos']['eficiencia'] > 0) {
            $ahorro = min(AHORRO_MAXIMO, AHORRO_EFICIENCIA * $r['activos']['eficiencia']) * 100;
            $lineas[] = $this->linea('⚙️', 'Tu eficiencia te ahorra un ' . $this->num($ahorro) . ' % en cada unidad que fabricas.',
                'buena', 'eficiencia', round($ahorro, 1), null);
        }
        if ($r['distribucion'] > 0) {
            $lineas[] = $this->linea('🚚', 'Mantener tu distribución te cuesta ' . $this->euros($r['distribucion']) . ' esta ronda.',
                'neutra', 'distribucion', $r['distribucion'], null);
        }

        // 6. Financiación
        if ($r['prestamo'] > 0) {
            $lineas[] = $this->linea('🏦', 'Has pedido un préstamo de ' . $this->euros($r['prestamo']) . '.',
                'neutra', 'prestamo', $r['prestamo'], null);
        }
        if ($r['intereses'] > 0) {
            $deuda = $r['deuda'] + $r['devuelto'];
            $texto = 'Pagas ' . $this->euros($r['intereses']) . ' de intereses por tu deuda de ' . $this->euros($deuda)
                . ' (tipo del ' . $this->num($p['interes'] * 100) . ' %).';
            if ($p['interes'] > MERCADO_NORMAL['interes']) {
                $texto .= ' Los tipos han subido: tu deuda sale más cara.';
            }
            $lineas[] = $this->linea('💸', $texto, 'mala', 'intereses', $r['intereses'], null);
        }

        // 7. Inversiones de esta ronda (se notarán más adelante)
        $decision = $this->partida->getDecision($c);
        foreach (ACTIVOS as $activo => $datos) {
            $euros = $decision->getInversionEuros($activo);
            if ($euros > 0) {
                $cuando = $this->partida->getRonda() + $datos['madura'];
                $lineas[] = $this->linea('🏗️',
                    'Has invertido ' . $this->euros($euros) . ' en ' . mb_strtolower($datos['nombre'])
                    . ($cuando > RONDAS ? ': ya no da tiempo a que se note, la partida termina antes.' : ': se notará en la ronda ' . $cuando . '.'),
                    $cuando > RONDAS ? 'mala' : 'neutra', 'inversion', $euros, $activo);
            }
        }

        // 8. Resultado
        $lineas[] = $this->linea($r['beneficio'] >= 0 ? '💰' : '🔻',
            ($r['beneficio'] >= 0 ? 'Beneficio' : 'Pérdidas') . ' de la ronda: ' . $this->euros($r['beneficio'])
            . ' (ingresas ' . $this->euros($r['ingresos']) . ' y pagas ' . $this->euros($r['impuesto']) . ' de impuestos al '
            . $this->num($p['impuesto'] * 100) . ' %).',
            $r['beneficio'] >= 0 ? 'buena' : 'mala', 'beneficio', $r['beneficio'], null);

        if ($r['devuelto'] > 0) {
            $lineas[] = $this->linea('🧾', 'Última ronda: devuelves toda tu deuda, ' . $this->euros($r['devuelto']) . '.',
                'neutra', 'devolucion', $r['devuelto'], null);
        }
        if (!$r['activa']) {
            $lineas[] = $this->linea('💥', 'Tu caja queda en ' . $this->euros($r['caja'])
                . ': tu empresa quiebra y deja de competir. A partir de ahora sois analistas del mercado.',
                'mala', 'quiebra', $r['caja'], null);
        }

        $this->informes[$c] = $lineas;
        return $lineas;
    }

    // ---- Noticias de la pared ----
    public function noticias()
    {
        $noticias = [];
        $empresas = $this->resultado['empresas'];

        if ($this->evento) {
            $noticias[] = new Noticia($this->evento->getIcono(), $this->evento->getNombre(),
                $this->evento->getDescripcion() . ' Favorece ' . $this->evento->getFavorece()
                . ' y perjudica ' . $this->evento->getPerjudica() . '.', 'neutra');
        }

        // Quiebras
        foreach ($empresas as $c => $r) {
            if (!$r['activa']) {
                $noticias[] = new Noticia('💥', '¡La ' . $this->nombre($c) . ' quiebra!',
                    'Se ha quedado sin dinero (' . $this->euros($r['caja']) . ') y deja de competir.', 'mala', $c);
            }
        }

        // Final de la partida
        if ($this->partida->esUltimaRonda()) {
            $ganadora = null;
            foreach ($empresas as $c => $r) {
                if ($r['activa'] && ($ganadora === null || $r['cuota'] > $empresas[$ganadora]['cuota'])) {
                    $ganadora = $c;
                }
            }
            if ($ganadora) {
                $noticias[] = new Noticia('🏆', '¡La ' . $this->nombre($ganadora) . ' gana Mercado en juego!',
                    'Termina con el ' . $this->num($empresas[$ganadora]['cuota']) . ' % del mercado.', 'buena', $ganadora);
            }
        }

        // Líder, mayor subida y mayor bajada de cuota
        $cuotas = array_map(fn($r) => $r['cuota'], $empresas);
        arsort($cuotas);
        $lider = array_key_first($cuotas);
        if ($lider && !$this->partida->esUltimaRonda()) {
            $noticias[] = new Noticia('👑', 'La ' . $this->nombre($lider) . ' lidera el mercado con un ' . $this->num($cuotas[$lider]) . ' %',
                $this->causa($lider, 'buena', 'Es la empresa que más atrae a los clientes.'), 'buena', $lider);
        }
        $cambios = [];
        foreach ($empresas as $c => $r) {
            $cambios[$c] = $r['cuota'] - $this->partida->getEmpresa($c)->getCuotaAnterior();
        }
        arsort($cambios);
        $sube = array_key_first($cambios);
        $baja = array_key_last($cambios);
        if ($sube && $sube !== $lider && $cambios[$sube] >= 1) {
            $noticias[] = new Noticia('📈', 'La ' . $this->nombre($sube) . ' gana ' . $this->num($cambios[$sube]) . ' puntos de cuota',
                $this->causa($sube, 'buena', 'Ha conseguido atraer a más clientes.'), 'buena', $sube);
        }
        if ($baja && $cambios[$baja] <= -1) {
            $noticias[] = new Noticia('📉', 'La ' . $this->nombre($baja) . ' pierde ' . $this->num(abs($cambios[$baja])) . ' puntos de cuota',
                $this->causa($baja, 'mala', 'Sus rivales han sido más atractivos.'), 'mala', $baja);
        }

        // Precios muy bajos, pérdidas y deudas
        foreach ($empresas as $c => $r) {
            if ($r['precio'] <= 40) {
                $noticias[] = new Noticia('🏷️', 'Precios de saldo en la ' . $this->nombre($c),
                    'Vende a ' . $r['precio'] . ' € la unidad. Gana clientes, pero cada venta le deja menos margen.', 'neutra', $c);
            }
            if ($r['activa'] && $r['beneficio'] < 0) {
                $noticias[] = new Noticia('🔻', 'La ' . $this->nombre($c) . ' cierra la ronda con pérdidas',
                    'Pierde ' . $this->euros(abs($r['beneficio'])) . '. Le queda ' . $this->euros($r['caja']) . ' en caja.', 'mala', $c);
            }
            if ($r['deuda'] >= 50000) {
                $noticias[] = new Noticia('🏦', 'La ' . $this->nombre($c) . ' acumula ' . $this->euros($r['deuda']) . ' de deuda',
                    'Cada ronda paga intereses. Si suben los tipos, le saldrá más cara.', 'mala', $c);
            }
        }

        if (!$noticias) {
            $noticias[] = new Noticia('🤝', 'Ronda tranquila en el mercado', 'Las cuotas apenas se mueven.', 'neutra');
        }
        return $noticias;
    }

    // ---- Resumen final: junta todo lo que le pasó a una empresa durante la partida ----
    public static function causasDePartida(PartidaMercado $partida, $codigo)
    {
        $intereses = 0;
        $impuestos = 0;
        $invertido = 0;
        $prestado = 0;
        $mejor = null;
        $peor = null;
        $eventos = [];
        foreach ($partida->getHistorial() as $ronda) {
            $r = $ronda['empresas'][$codigo] ?? null;
            if (!$r) {
                continue;
            }
            $intereses += $r['intereses'];
            $impuestos += $r['impuesto'];
            $invertido += $r['inversion'];
            $prestado += $r['prestamo'];
            foreach ($ronda['informes'][$codigo] ?? [] as $linea) {
                if ($linea['categoria'] === 'cuota') {
                    if ($mejor === null || $linea['valor'] > $mejor['valor']) {
                        $mejor = ['ronda' => $ronda['ronda'], 'valor' => $linea['valor']];
                    }
                    if ($peor === null || $linea['valor'] < $peor['valor']) {
                        $peor = ['ronda' => $ronda['ronda'], 'valor' => $linea['valor']];
                    }
                }
            }
            $evento = EventoMercado::buscar($ronda['evento']);
            if ($evento) {
                $eventos[] = $evento->getIcono() . ' ' . $evento->getNombre() . ' (ronda ' . $ronda['ronda'] . ')';
            }
        }
        $lineas = [];
        if ($mejor && $mejor['valor'] >= 0.5) {
            $lineas[] = ['icono' => '📈', 'tipo' => 'buena',
                'texto' => 'Su mejor ronda fue la ' . $mejor['ronda'] . ': ganó ' . Vista::num($mejor['valor']) . ' puntos de cuota.'];
        }
        if ($peor && $peor['valor'] <= -0.5) {
            $lineas[] = ['icono' => '📉', 'tipo' => 'mala',
                'texto' => 'Su peor ronda fue la ' . $peor['ronda'] . ': perdió ' . Vista::num(abs($peor['valor'])) . ' puntos de cuota.'];
        }
        $lineas[] = ['icono' => '🏗️', 'tipo' => 'neutra', 'texto' => 'Invirtió ' . Vista::euros($invertido) . ' en total.'];
        if ($prestado > 0) {
            $lineas[] = ['icono' => '🏦', 'tipo' => 'neutra',
                'texto' => 'Pidió ' . Vista::euros($prestado) . ' en préstamos y pagó ' . Vista::euros($intereses) . ' de intereses.'];
        }
        $lineas[] = ['icono' => '🏛️', 'tipo' => 'neutra', 'texto' => 'Pagó ' . Vista::euros($impuestos) . ' en impuestos.'];
        if ($eventos) {
            $lineas[] = ['icono' => '🌐', 'tipo' => 'neutra', 'texto' => 'Eventos que vivió: ' . implode(', ', $eventos) . '.'];
        }
        return $lineas;
    }

    // ---- Ayudas ----
    private function linea($icono, $texto, $tipo, $categoria, $valor, $origen)
    {
        return ['icono' => $icono, 'texto' => $texto, 'tipo' => $tipo,
                'categoria' => $categoria, 'valor' => $valor, 'origen' => $origen];
    }

    // Por qué sube o baja la cuota de una empresa, en tercera persona (para las noticias)
    private function causa($c, $tipo, $porDefecto)
    {
        foreach ($this->informes[$c] ?? [] as $linea) {
            if ($linea['tipo'] !== $tipo) {
                continue;
            }
            $nombre = isset(ACTIVOS[$linea['origen'] ?? '']) ? mb_strtolower(ACTIVOS[$linea['origen']]['nombre']) : '';
            switch ($linea['categoria']) {
                case 'precio_bajo':
                    return 'Motivo: vende más barato que la media del mercado.';
                case 'precio_alto':
                    return 'Motivo: vende más caro que la media del mercado.';
                case 'activo_alto':
                    return 'Motivo: tiene más ' . $nombre . ' que sus rivales.';
                case 'activo_bajo':
                    return 'Motivo: sus rivales tienen más ' . $nombre . '.';
            }
        }
        return $porDefecto;
    }

    private function motivoCostes($p)
    {
        $motivos = [];
        if ($p['materiales'] != 1) {
            $motivos[] = $p['materiales'] > 1 ? 'materiales más caros' : 'materiales más baratos';
        }
        if ($p['salarios'] != 1) {
            $motivos[] = $p['salarios'] > 1 ? 'salarios más altos' : 'salarios más bajos';
        }
        return implode(' y ', $motivos);
    }

    private function nombre($c) { return mb_strtolower($this->partida->getEmpresa($c)->getNombre()); }
    private function num($n, $d = 1) { return Vista::num($n, $d); }
    private function entero($n) { return number_format($n, 0, ',', '.'); }
    private function euros($n) { return Vista::euros($n); }
}
