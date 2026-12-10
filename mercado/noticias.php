<?php
// Pared de NOTICIAS de Mercado en juego: titulares de la última ronda cerrada, con su causa.
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'PartidaMercado');
SimuladorMercado::comprobarTiempo($almacen);
$partida = $almacen->leer();
$ultima = $partida ? $partida->getUltimaRondaCerrada() : null;

VistaMercado::cabecera('Noticias', REFRESCO, 'pared tema-mercado');
?>
<header class="barra">
    <h1>📰 Noticias <?= $ultima ? 'de la ronda ' . $ultima['ronda'] : '' ?></h1>
    <?php if ($partida): ?>
        <div class="anio">Ronda <strong><?= $partida->getRonda() ?></strong> / <?= RONDAS ?></div>
        <?= VistaMercado::tiempo($partida) ?>
    <?php endif; ?>
</header>

<main class="contenido">
    <?php if (!$partida): ?>
        <div class="tarjeta"><p>Esperando a que el profesor cree la partida…</p></div>
    <?php elseif (!$ultima): ?>
        <div class="tarjeta">
            <h2>Todavía no ha terminado ninguna ronda</h2>
            <p>Las noticias aparecerán cuando se cierre la ronda <?= $partida->getRonda() ?>.</p>
        </div>
    <?php else: ?>
        <div class="noticias">
            <?php foreach ($partida->getNoticias() as $noticia):
                $protagonista = $noticia->getPais() ? $partida->getEmpresa($noticia->getPais()) : null; ?>
                <article class="tarjeta noticia <?= VistaMercado::e($noticia->getTipo()) ?>">
                    <div class="noticia-icono"><?= $noticia->getIcono() ?></div>
                    <div>
                        <h2><?php if ($protagonista): ?><?= VistaMercado::punto($protagonista) ?><?php endif; ?>
                            <?= VistaMercado::e($noticia->getTitular()) ?></h2>
                        <p><?= VistaMercado::e($noticia->getDetalle()) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php
VistaMercado::pie();
