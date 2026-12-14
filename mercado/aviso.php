<?php
// Franja de "última hora" del panel de una empresa (va dentro de un <iframe> y se recarga sola).
// Muestra el evento de la ronda y el tiempo que queda.
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'PartidaMercado');
SimuladorMercado::comprobarTiempo($almacen);

$partida = $almacen->leer();
$empresa = $partida ? $partida->getEmpresaPorToken((string) ($_GET['t'] ?? '')) : null;
$jugando = $empresa && $partida->estaJugando();
$evento = $jugando ? $partida->getEventoPendiente() : null;
$reloj = $jugando ? '⏱️ ' . VistaMercado::minutos($partida->getSegundosRestantes()) : '';

VistaMercado::paginaFranja(
    $evento ? [$evento->getIcono(), $evento->getNombre(), $evento->getDescripcion() . ' Favorece ' . $evento->getFavorece() . '.'] : null,
    $reloj,
    'tema-mercado empresa',
    $empresa ? VistaMercado::colores($empresa) : ''
);
