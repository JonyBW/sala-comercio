<?php
// Resumen de la partida: clasificación, cómo ha quedado cada empresa y qué le afectó.
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'PartidaMercado');
$partida = $almacen->leer();

if (!$partida || !$partida->getHistorial()) {
    VistaMercado::cabecera('Resumen', 0, 'centrado tema-mercado');
    echo '<div class="tarjeta login"><h1>Resumen</h1><p>Todavía no se ha jugado ninguna ronda.</p>'
        . '<p><a class="boton" href="profesor.php">Panel del profesor</a></p></div>';
    VistaMercado::pie();
    exit;
}

$historial = $partida->getHistorial();
$ganadora = $partida->getGanadora();

// Clasificación: primero las activas por cuota (y caja − deuda), después las quebradas
$clasificacion = $partida->getEmpresas();
uasort($clasificacion, function ($a, $b) {
    return [$b->isActiva(), $b->getCuota(), $b->getCaja() - $b->getDeuda()]
       <=> [$a->isActiva(), $a->getCuota(), $a->getCaja() - $a->getDeuda()];
});

VistaMercado::cabecera('Resumen · Mercado en juego', 0, 'tema-mercado');
?>
<header class="barra">
    <h1>🏁 Resumen de Mercado en juego</h1>
    <div class="anio"><strong><?= count($historial) ?></strong> de <?= RONDAS ?> rondas jugadas</div>
    <nav><a class="boton" href="profesor.php">Panel del profesor</a></nav>
</header>

<main class="contenido">
    <?php if (!$partida->estaTerminada()): ?>
        <p class="aviso">La partida sigue en curso: esto es el resumen hasta ahora.</p>
    <?php endif; ?>

    <section class="tarjeta">
        <h2>🏆 Clasificación</h2>
        <?php if ($ganadora && $partida->estaTerminada()): ?>
            <p class="ganadora"><?= VistaMercado::punto($ganadora) ?> Gana la <strong><?= VistaMercado::e(mb_strtolower($ganadora->getNombre())) ?></strong>
               con el <?= VistaMercado::num($ganadora->getCuota()) ?> % del mercado.</p>
        <?php elseif (!$ganadora): ?>
            <p class="aviso malo">Todas las empresas han quebrado: no hay ganadora.</p>
        <?php endif; ?>
        <ol class="ranking">
            <?php foreach ($clasificacion as $empresa): ?>
                <li>
                    <?= VistaMercado::punto($empresa) ?>
                    <strong><?= VistaMercado::e($empresa->getNombre()) ?></strong>
                    <?php if ($empresa->isActiva()): ?>
                        <span><?= VistaMercado::num($empresa->getCuota()) ?> % del mercado</span>
                        <span class="nota">· caja <?= VistaMercado::euros($empresa->getCaja()) ?> · beneficio total <?= VistaMercado::euros($empresa->getBeneficioAcumulado()) ?></span>
                    <?php else: ?>
                        <span class="etiqueta malo">en quiebra</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <?php foreach ($clasificacion as $codigo => $empresa): ?>
        <section class="tarjeta resumen-pais empresa-tarjeta" style="<?= VistaMercado::e(VistaMercado::colores($empresa)) ?>">
            <div class="pais-cabecera">
                <span class="punto grande" style="background:<?= VistaMercado::e($empresa->getColor()) ?>"></span>
                <h2><?= VistaMercado::e($empresa->getNombre()) ?></h2>
            </div>

            <div class="dos-columnas">
                <div>
                    <h3>Cómo ha quedado</h3>
                    <table>
                        <tr><th></th><th>Inicio</th><th>Final</th></tr>
                        <tr><td>📊 Cuota</td><td>25 %</td><td><strong><?= VistaMercado::num($empresa->getCuota()) ?> %</strong>
                            <?= VistaMercado::flecha($empresa->getCuota() - 25, true, ' pts') ?></td></tr>
                        <tr><td>💶 Caja</td><td><?= VistaMercado::euros(CAJA_INICIAL) ?></td><td><strong><?= VistaMercado::euros($empresa->getCaja()) ?></strong></td></tr>
                        <tr><td>🏦 Deuda</td><td>0 €</td><td><strong><?= VistaMercado::euros($empresa->getDeuda()) ?></strong></td></tr>
                        <tr><td>💰 Beneficio total</td><td>—</td><td><strong><?= VistaMercado::euros($empresa->getBeneficioAcumulado()) ?></strong></td></tr>
                    </table>
                    <h3>Activos al final</h3>
                    <?= VistaMercado::activos($empresa) ?>
                </div>
                <div>
                    <h3>Lo que más le afectó</h3>
                    <?= VistaMercado::informe(CronistaMercado::causasDePartida($partida, $codigo)) ?>
                </div>
            </div>

            <h3>Ronda a ronda</h3>
            <table class="evolucion">
                <tr><th>Ronda</th><th>Precio</th><th>Unidades</th><th>Cuota</th><th>Beneficio</th><th>Caja</th><th>Deuda</th><th>Evento</th></tr>
                <?php foreach ($historial as $ronda):
                    $r = $ronda['empresas'][$codigo] ?? null;
                    $evento = EventoMercado::buscar($ronda['evento']); ?>
                    <tr>
                        <td><?= $ronda['ronda'] ?></td>
                        <?php if ($r): ?>
                            <td><?= $r['precio'] ?> €</td>
                            <td><?= VistaMercado::num($r['unidades'], 0) ?></td>
                            <td><?= VistaMercado::num($r['cuota']) ?> %</td>
                            <td><?= VistaMercado::euros($r['beneficio']) ?></td>
                            <td><?= VistaMercado::euros($r['caja']) ?></td>
                            <td><?= VistaMercado::euros($r['deuda']) ?></td>
                        <?php else: ?>
                            <td colspan="6" class="nota">En quiebra</td>
                        <?php endif; ?>
                        <td><?= $evento ? $evento->getIcono() . ' ' . VistaMercado::e($evento->getNombre()) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    <?php endforeach; ?>
</main>
<?php
VistaMercado::pie();
