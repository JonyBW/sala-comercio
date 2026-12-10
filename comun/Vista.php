<?php
// Ayudas para pintar el HTML que sirven para cualquier juego.
// Cada juego tiene su propia clase que hereda de esta (VistaComercio, VistaMercado).
class Vista
{
    // Escapa texto para meterlo en el HTML
    public static function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }

    public static function num($numero, $decimales = 1)
    {
        $texto = number_format((float) $numero, $decimales, ',', '.');
        return $decimales > 0 ? preg_replace('/,0+$/', '', $texto) : $texto;
    }

    public static function euros($cantidad)
    {
        return number_format((float) $cantidad, 0, ',', '.') . ' €';
    }

    // $refresco = segundos para recargar sola (0 = no recarga)
    // $base = ruta hasta la raíz de la web ('../' desde la carpeta de un juego, '' desde la raíz)
    // $estiloBody = estilos para el <body> (por ejemplo, los colores de una empresa)
    public static function cabecera($titulo, $refresco = 0, $claseBody = '', $base = '../', $estiloBody = '')
    {
        header('Cache-Control: no-store');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        if ($refresco > 0) {
            echo '<meta http-equiv="refresh" content="' . (int) $refresco . '">';
        }
        echo '<title>' . self::e($titulo) . '</title>';
        echo '<link rel="stylesheet" href="' . self::e($base) . 'css/estilo.css">';
        echo '</head><body class="' . self::e($claseBody) . '"' . ($estiloBody ? ' style="' . self::e($estiloBody) . '"' : '') . '>';
    }

    public static function pie()
    {
        echo '</body></html>';
    }

    // Flecha verde o roja según si el cambio es bueno o malo
    public static function flecha($diferencia, $subirEsBueno = true, $sufijo = '', $decimales = 1)
    {
        $diferencia = round($diferencia, $decimales);
        if (abs($diferencia) < pow(10, -$decimales)) {
            return '<span class="cambio igual">=</span>';
        }
        $sube = $diferencia > 0;
        $bueno = $sube === $subirEsBueno;
        return '<span class="cambio ' . ($bueno ? 'bueno' : 'malo') . '">' . ($sube ? '▲ +' : '▼ ')
            . self::num($diferencia, $decimales) . self::e($sufijo) . '</span>';
    }

    // Lista de líneas de un informe: [icono, texto, tipo]
    public static function informe($lineas)
    {
        $html = '<ul class="informe">';
        foreach ($lineas as $linea) {
            $html .= '<li class="' . self::e($linea['tipo']) . '"><span class="icono">' . $linea['icono'] . '</span>'
                . self::e($linea['texto']) . '</li>';
        }
        return $html . '</ul>';
    }

    // Pantalla de contraseña del profesor (igual en todos los juegos)
    public static function paginaLogin($codigoJuego, $error, $claseBody = 'centrado')
    {
        $juego = JUEGOS[$codigoJuego];
        self::cabecera('Profesor · ' . $juego['nombre'], 0, $claseBody);
        ?>
        <div class="tarjeta login">
            <div class="icono-juego"><?= $juego['icono'] ?></div>
            <h1><?= self::e($juego['nombre']) ?></h1>
            <p>Panel del profesor</p>
            <?php if ($error): ?>
                <p class="aviso malo">Contraseña incorrecta.</p>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="accion" value="entrar">
                <input type="password" name="password" placeholder="Contraseña" required autofocus>
                <button class="boton principal">Entrar</button>
            </form>
            <p><a href="../index.php">← Elegir otro juego</a></p>
        </div>
        <?php
        self::pie();
    }
}
