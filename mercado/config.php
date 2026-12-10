<?php
// =====================================================================
//  CONFIGURACIÓN DEL JUEGO "MERCADO EN JUEGO"
//  Cuatro empresas de pequeños electrodomésticos inteligentes se reparten un mismo mercado.
//  Todo lo que se puede ajustar sin tocar la lógica está aquí.
// =====================================================================
require_once dirname(__DIR__) . '/config.php';   // configuración común (contraseña, refresco...)

// ---- General ----
const ARCHIVO_PARTIDA = CARPETA_DATOS . '/mercado.json';
const RONDAS          = 6;      // la partida dura 6 rondas
const TIEMPO_RONDA    = 480;    // segundos por ronda (8 minutos). Al acabar se cierra sola

// ---- Empresas (colores de parchís) ----
// color = color vivo | fondo = gris oscuro con el tono del color | tarjeta = un poco más claro
// texto = color del texto encima del color vivo (en el amarillo se lee mejor oscuro)
const EMPRESAS = [
    'roja'     => ['nombre' => 'Empresa roja',     'color' => '#e04848', 'fondo' => '#2e2224', 'tarjeta' => '#3f2c2e', 'texto' => '#ffffff'],
    'azul'     => ['nombre' => 'Empresa azul',     'color' => '#3a7be0', 'fondo' => '#1f2633', 'tarjeta' => '#2a3446', 'texto' => '#ffffff'],
    'amarilla' => ['nombre' => 'Empresa amarilla', 'color' => '#e8b923', 'fondo' => '#302b1e', 'tarjeta' => '#423b28', 'texto' => '#2b2205'],
    'verde'    => ['nombre' => 'Empresa verde',    'color' => '#33a85a', 'fondo' => '#1f2b24', 'tarjeta' => '#2a3b31', 'texto' => '#ffffff'],
];

// ---- Situación inicial de cada empresa ----
const CAJA_INICIAL   = 100000;
const PRECIO_INICIAL = 50;

// ---- Reglas del mercado ----
const MERCADO_BASE     = 10000;  // unidades que se venden en total cada ronda (sin eventos)
const PRECIO_REFERENCIA = 50;    // precio con el que se compara el atractivo
const PRECIO_MINIMO    = 30;
const PRECIO_MAXIMO    = 80;
const COSTE_MATERIALES = 18;     // € por unidad
const COSTE_TRABAJO    = 12;     // € por unidad
const GASTOS_FIJOS     = 10000;  // € por ronda
const COSTE_DISTRIBUCION = 800;  // € por ronda por cada nivel de distribución
const AHORRO_EFICIENCIA = 0.05;  // cada nivel de eficiencia abarata un 5 % el coste por unidad
const AHORRO_MAXIMO    = 0.25;   // como mucho un 25 %

// ---- Inversiones ----
// Cada 10.000 € = 1 nivel. Máximo 5 niveles por activo. Las barras van de 0 a 20 (miles de €).
// madura = rondas que tarda en notarse | peso = parámetro del evento que dice cuánto atrae
const INVERSION_MAXIMA = 20;     // miles de € por activo y ronda
const EUROS_POR_NIVEL  = 10000;
const NIVEL_MAXIMO     = 5;
const ACTIVOS = [
    'marca'        => ['nombre' => 'Marca',        'icono' => '⭐', 'madura' => 1, 'peso' => 'peso_marca',
                       'ayuda' => 'Calidad percibida: atrae a quien no solo mira el precio.'],
    'innovacion'   => ['nombre' => 'Innovación',   'icono' => '💡', 'madura' => 2, 'peso' => 'peso_innovacion',
                       'ayuda' => 'Mejores prestaciones en tus productos.'],
    'distribucion' => ['nombre' => 'Distribución', 'icono' => '🚚', 'madura' => 1, 'peso' => 'peso_distribucion',
                       'ayuda' => 'Llegar a más tiendas. Mantenerla cuesta 800 € por nivel cada ronda.'],
    'eficiencia'   => ['nombre' => 'Eficiencia',   'icono' => '⚙️', 'madura' => 2, 'peso' => null,
                       'ayuda' => 'Fabricar más barato: cada nivel ahorra un 5 % por unidad.'],
    'barrera'      => ['nombre' => 'Barrera competitiva', 'icono' => '🛡️', 'madura' => 2, 'peso' => 'peso_barrera',
                       'ayuda' => 'Patentes y clientes fieles que no se van con la competencia.'],
];

// ---- Préstamos ----
const PRESTAMO_MAXIMO = 50;      // miles de € por ronda (la barra va de 5 en 5)
const DEUDA_MAXIMA    = 100000;  // € de deuda acumulada como mucho
// En la última ronda se devuelve toda la deuda. Si la caja queda en negativo, la empresa quiebra.

// ---- Parámetros normales del mercado (sin evento) ----
//   demanda:      multiplica las unidades que se venden en total
//   elasticidad:  cuánto importa el precio (más alto = la gente mira más el precio)
//   peso_*:       cuánto atrae cada nivel de marca, innovación, distribución y barrera
//   materiales / salarios: multiplican esos costes
//   interes:      lo que se paga cada ronda por la deuda
//   impuesto:     impuesto sobre los beneficios
const MERCADO_NORMAL = [
    'demanda' => 1, 'elasticidad' => 1.7,
    'peso_marca' => 0.08, 'peso_innovacion' => 0.08, 'peso_distribucion' => 0.07, 'peso_barrera' => 0.025,
    'materiales' => 1, 'salarios' => 1, 'interes' => 0.02, 'impuesto' => 0.25,
];

// ---- Eventos ----
// Solo duran la ronda en la que se lanzan. Solo se escribe lo que cambia respecto a MERCADO_NORMAL.
//   favorece / perjudica: frases para el informe y las noticias
const EVENTOS_MERCADO = [
    'irpf' => [
        'nombre' => 'Rebaja del IRPF', 'icono' => '💶',
        'descripcion' => 'Los hogares tienen más dinero: compran más y se fijan más en la calidad que en el precio.',
        'cambios' => ['demanda' => 1.1, 'elasticidad' => 0.65, 'peso_marca' => 0.23, 'peso_innovacion' => 0.25],
        'favorece' => 'a las empresas con marca e innovación', 'perjudica' => 'a quien compite solo con precio bajo',
    ],
    'recesion' => [
        'nombre' => 'Caída del consumo', 'icono' => '📉',
        'descripcion' => 'Hay crisis: se vende menos y la gente busca sobre todo lo más barato.',
        'cambios' => ['demanda' => 0.8, 'elasticidad' => 2.8, 'peso_marca' => 0.035, 'peso_innovacion' => 0.03],
        'favorece' => 'a las empresas con precios bajos', 'perjudica' => 'a las empresas caras',
    ],
    'inflacion' => [
        'nombre' => 'Inflación y tipos altos', 'icono' => '🔥',
        'descripcion' => 'Suben los materiales, los salarios y los intereses de los préstamos. La gente compra menos.',
        'cambios' => ['demanda' => 0.9, 'elasticidad' => 2.5, 'peso_marca' => 0.055, 'peso_innovacion' => 0.035,
                      'materiales' => 1.2, 'salarios' => 1.1, 'interes' => 0.05],
        'favorece' => 'a las empresas sin deuda y eficientes', 'perjudica' => 'a las empresas endeudadas',
    ],
    'materias' => [
        'nombre' => 'Materias primas baratas', 'icono' => '🪨',
        'descripcion' => 'Los materiales bajan un 20 %: fabricar cuesta menos a todos.',
        'cambios' => ['materiales' => 0.8],
        'favorece' => 'a todas: mejora el margen de cada unidad', 'perjudica' => 'a nadie',
    ],
    'salarios' => [
        'nombre' => 'Subida salarial', 'icono' => '👷',
        'descripcion' => 'Los salarios suben un 20 %: fabricar cada unidad cuesta más.',
        'cambios' => ['salarios' => 1.2],
        'favorece' => 'a las empresas eficientes', 'perjudica' => 'a las empresas con poco margen',
    ],
    'sociedades' => [
        'nombre' => 'Subida del impuesto de sociedades', 'icono' => '🏛️',
        'descripcion' => 'El impuesto sobre los beneficios pasa del 25 % al 35 %. No cambia lo que compra la gente.',
        'cambios' => ['impuesto' => 0.35],
        'favorece' => 'a nadie', 'perjudica' => 'a las empresas con más beneficios',
    ],
    'logistica' => [
        'nombre' => 'Crisis logística', 'icono' => '🚢',
        'descripcion' => 'Hay problemas para transportar: suben los materiales y vende más quien tiene buena distribución.',
        'cambios' => ['demanda' => 0.9, 'peso_distribucion' => 0.25, 'materiales' => 1.15],
        'favorece' => 'a las empresas con distribución', 'perjudica' => 'a las empresas sin red de tiendas',
    ],
    'tecnologica' => [
        'nombre' => 'Moda tecnológica', 'icono' => '📱',
        'descripcion' => 'Se ponen de moda los aparatos inteligentes: la gente quiere lo más innovador.',
        'cambios' => ['demanda' => 1.05, 'elasticidad' => 1.2, 'peso_innovacion' => 0.3],
        'favorece' => 'a las empresas innovadoras', 'perjudica' => 'a las empresas que no innovan',
    ],
];

// ---- Carga automática de las clases de este juego (mercado/clases/) ----
spl_autoload_register(function ($clase) {
    $archivo = __DIR__ . '/clases/' . $clase . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});
