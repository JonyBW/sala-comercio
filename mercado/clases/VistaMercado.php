<?php
// Ayudas de HTML propias de Mercado en juego (las generales están en comun/Vista.php).
class VistaMercado extends Vista
{
    // Variables CSS con los colores de la empresa (para el <body> o para una tarjeta)
    public static function colores(Empresa $empresa)
    {
        return '--fondo:' . $empresa->getFondo() . ';--tarjeta:' . $empresa->getTarjeta() . ';--acento:' . $empresa->getColor()
            . ';--color:' . $empresa->getColor() . ';--sobre-acento:' . $empresa->getColorTexto() . ';';
    }

    public static function punto(Empresa $empresa)
    {
        return '<span class="punto" style="background:' . self::e($empresa->getColor()) . '"></span>';
    }

    public static function minutos($segundos)
    {
        return floor($segundos / 60) . ':' . str_pad($segundos % 60, 2, '0', STR_PAD_LEFT);
    }

    // Barra del tiempo que queda. Se vacía sola con una animación CSS (no necesita JavaScript)
    public static function tiempo(PartidaMercado $partida)
    {
        if (!$partida->estaJugando()) {
            return '';
        }
        $restante = $partida->getSegundosRestantes();
        $porcentaje = round($restante / TIEMPO_RONDA * 100, 1);
        return '<div class="tiempo"><span>⏱️ Quedan <strong>' . self::minutos($restante) . '</strong></span>'
            . '<div class="tiempo-barra"><i style="--inicio:' . $porcentaje . '%;animation-duration:' . $restante . 's"></i></div></div>';
    }

    // Tarjetas con los números de una empresa
    public static function indicadores(Empresa $empresa, $grande = false)
    {
        $cuotaAnterior = $empresa->getCuotaAnterior();
        $cajaAnterior = $empresa->getCajaAnterior();
        $datos = [
            ['📊 Cuota de mercado', self::num($empresa->getCuota()) . '<small> %</small>',
                $cuotaAnterior === null ? '' : self::flecha($empresa->getCuota() - $cuotaAnterior, true, ' pts')],
            ['💶 Caja', self::euros($empresa->getCaja()),
                $cajaAnterior === null ? '' : self::flecha(($empresa->getCaja() - $cajaAnterior) / 1000, true, ' mil €')],
            ['🏦 Deuda', self::euros($empresa->getDeuda()), ''],
            ['💰 Beneficio última ronda', self::euros($empresa->getBeneficio()), ''],
        ];
        $html = '<div class="indicadores' . ($grande ? ' grandes' : '') . '">';
        foreach ($datos as [$nombre, $valor, $flecha]) {
            $html .= '<div class="indicador"><span class="ind-nombre">' . self::e($nombre) . '</span>'
                . '<span class="ind-valor">' . $valor . '</span>' . $flecha . '</div>';
        }
        return $html . '</div>';
    }

    // Niveles de los activos (0 a 5) con lo que está por llegar
    public static function activos(Empresa $empresa)
    {
        $html = '<div class="activos">';
        foreach (ACTIVOS as $clave => $datos) {
            $nivel = $empresa->getActivo($clave);
            $html .= '<div class="activo"><span>' . $datos['icono'] . ' ' . self::e($datos['nombre']) . '</span>'
                . '<div class="nivel"><i style="width:' . ($nivel / NIVEL_MAXIMO * 100) . '%"></i></div>'
                . '<small>nivel ' . self::num($nivel) . ' / ' . NIVEL_MAXIMO;
            foreach ($empresa->getPendientes() as $p) {
                if ($p['activo'] === $clave) {
                    $html .= ' · +' . self::num($p['niveles']) . ' en la ronda ' . $p['ronda'];
                }
            }
            $html .= '</small></div>';
        }
        return $html . '</div>';
    }
}
