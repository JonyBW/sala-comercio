<?php
// Ayudas de HTML propias de Comercio mundial (las generales están en comun/Vista.php).
class VistaComercio extends Vista
{
    const INDICADORES = [
        'pib'       => ['nombre' => 'Dinero (PIB)', 'icono' => '💰', 'unidad' => ' mil M€', 'subirEsBueno' => true],
        'empleo'    => ['nombre' => 'Empleo',       'icono' => '👷', 'unidad' => ' %',      'subirEsBueno' => true],
        'precios'   => ['nombre' => 'Precios',      'icono' => '🏷️', 'unidad' => '',        'subirEsBueno' => false],
        'bienestar' => ['nombre' => 'Bienestar',    'icono' => '🙂', 'unidad' => ' / 100',  'subirEsBueno' => true],
    ];

    public static function bandera(Pais $pais, $clase = 'bandera')
    {
        return '<img class="' . self::e($clase) . '" src="' . self::e($pais->getBandera()) . '" alt="'
            . self::e($pais->getNombre()) . '">';
    }

    // Flecha de cambio de un indicador (vacío si no hay valor anterior)
    public static function cambio($indicador, $actual, $anterior)
    {
        if ($anterior === null) {
            return '';
        }
        return self::flecha($actual - $anterior, self::INDICADORES[$indicador]['subirEsBueno']);
    }

    // Las 4 tarjetas de indicadores de un país
    public static function indicadores(Pais $pais, $grande = false)
    {
        $actuales = $pais->getIndicadores();
        $anteriores = $pais->getIndicadoresAnteriores();
        $html = '<div class="indicadores' . ($grande ? ' grandes' : '') . '">';
        foreach (self::INDICADORES as $clave => $datos) {
            $html .= '<div class="indicador">'
                . '<span class="ind-nombre">' . $datos['icono'] . ' ' . self::e($datos['nombre']) . '</span>'
                . '<span class="ind-valor">' . self::num($actuales[$clave]) . '<small>' . self::e($datos['unidad']) . '</small></span>'
                . self::cambio($clave, $actuales[$clave], $anteriores[$clave] ?? null)
                . '</div>';
        }
        return $html . '</div>';
    }
}
