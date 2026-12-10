<?php
// =====================================================================
//  CONFIGURACIÓN COMÚN A TODOS LOS JUEGOS
//  Cada juego tiene además su propio config.php en su carpeta.
// =====================================================================

const PASSWORD_PROFE = 'cambiame';   // <-- CAMBIA ESTA CONTRASEÑA (vale para todos los juegos)
const REFRESCO       = 3;            // segundos entre recargas de las pantallas
const CARPETA_DATOS  = __DIR__ . '/datos';

// Juegos disponibles: carpeta => datos para la pantalla de elegir juego
const JUEGOS = [
    'comercio' => [
        'nombre' => 'Comercio mundial',
        'icono' => '🌍',
        'descripcion' => 'Cada grupo dirige un país: aranceles, inversión y crisis mundiales.',
        'materia' => 'Economía · ESO y Bachillerato',
    ],
    'mercado' => [
        'nombre' => 'Mercado en juego',
        'icono' => '📈',
        'descripcion' => 'Cuatro empresas se disputan un mismo mercado: precio, inversiones y préstamos.',
        'materia' => 'Administración y Finanzas · FP',
    ],
];

// Carga automática de las clases compartidas (carpeta comun/)
spl_autoload_register(function ($clase) {
    $archivo = __DIR__ . '/comun/' . $clase . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});
