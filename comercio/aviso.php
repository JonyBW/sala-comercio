<?php
// Franja de "última hora" del panel de un país (va dentro de un <iframe> y se recarga sola).
// Muestra el evento que ha lanzado el profesor para este año.
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'Partida');

$partida = $almacen->leer();
$pais = $partida ? $partida->getPaisPorToken((string) ($_GET['t'] ?? '')) : null;
$evento = ($pais && $partida->estaJugando()) ? $partida->getEventoPendiente() : null;

VistaComercio::paginaFranja(
    $evento ? [$evento->getIcono(), $evento->getNombre(), $evento->getDescripcion() . ' Se aplicará al cerrar el año ' . $partida->getAnio() . '.'] : null
);
