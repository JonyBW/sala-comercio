<?php
// Pared del MERCADO: gráfico circular con la cuota de cada empresa y su evolución ronda a ronda.
// Se dibuja con SVG generado desde PHP (no necesita JavaScript).
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'PartidaMercado');
SimuladorMercado::comprobarTiempo($almacen);
$partida = $almacen->leer();

if (!$partida) {
    VistaMercado::cabecera('Mercado', REFRESCO, 'pared centrado tema-mercado');
    echo '<div class="tarjeta login"><h1>📊 Cuota de mercado</h1><p>Esperando a que el profesor cree la partida…</p></div>';
    VistaMercado::pie();
    exit;
}

$ultima = $partida->getUltimaRondaCerrada();
$titulo = $ultima ? 'Cuota de mercado tras la ronda ' . $ultima['ronda'] : 'Cuota de mercado al empezar';

// Gráfico circular: un arco por empresa (círculos con trazo discontinuo)
$radio = 120;
$circunferencia = 2 * M_PI * $radio;
$giro = -90;
$arcos = [];
foreach ($partida->getEmpresas() as $empresa) {
    $parte = $empresa->getCuota() / 100;
    if ($parte > 0) {
        $arcos[] = ['color' => $empresa->getColor(), 'largo' => $parte * $circunferencia, 'giro' => $giro];
        $giro += $parte * 360;
    }
}

// Evolución: cuotas al empezar y después de cada ronda
$evolucion = [['nombre' => 'Inicio', 'cuotas' => array_fill_keys(array_keys(EMPRESAS), 100 / count(EMPRESAS))]];
foreach ($partida->getHistorial() as $ronda) {
    $cuotas = array_fill_keys(array_keys(EMPRESAS), 0);
    foreach ($ronda['empresas'] as $codigo => $r) {
        $cuotas[$codigo] = $r['cuota'];
    }
    $evento = EventoMercado::buscar($ronda['evento']);
    $evolucion[] = ['nombre' => 'Ronda ' . $ronda['ronda'] . ($evento ? ' · ' . $evento->getIcono() . ' ' . $evento->getNombre() : ''),
                    'cuotas' => $cuotas];
}

VistaMercado::cabecera('Mercado · ' . $titulo, REFRESCO, 'pared tema-mercado');
?>
<header class="barra">
    <h1>📊 <?= VistaMercado::e($titulo) ?></h1>
    <div class="anio">Ronda <strong><?= $partida->getRonda() ?></strong> / <?= RONDAS ?></div>
    <?= VistaMercado::tiempo($partida) ?>
</header>

<main class="contenido">
    <section class="tarjeta mercado-grafico">
        <svg viewBox="0 0 320 320" class="tarta" xmlns="http://www.w3.org/2000/svg">
            <circle cx="160" cy="160" r="<?= $radio ?>" fill="none" stroke="#2c3038" stroke-width="60"/>
            <?php foreach ($arcos as $a): ?>
                <circle cx="160" cy="160" r="<?= $radio ?>" fill="none" stroke="<?= VistaMercado::e($a['color']) ?>" stroke-width="60"
                        stroke-dasharray="<?= round($a['largo'], 2) ?> <?= round($circunferencia, 2) ?>"
                        transform="rotate(<?= round($a['giro'], 2) ?> 160 160)"/>
            <?php endforeach; ?>
            <text x="160" y="155" text-anchor="middle" class="tarta-total"><?= VistaMercado::num($ultima['demanda'] ?? MERCADO_BASE, 0) ?></text>
            <text x="160" y="182" text-anchor="middle" class="tarta-texto">unidades vendidas</text>
        </svg>

        <div class="leyenda-empresas">
            <?php
            $ordenadas = $partida->getEmpresas();
            uasort($ordenadas, fn($a, $b) => $b->getCuota() <=> $a->getCuota());
            foreach ($ordenadas as $empresa): $r = $ultima['empresas'][$empresa->getCodigo()] ?? null; ?>
                <div class="fila-empresa <?= $empresa->isActiva() ? '' : 'quebrada' ?>" style="<?= VistaMercado::e(VistaMercado::colores($empresa)) ?>">
                    <?= VistaMercado::punto($empresa) ?>
                    <div>
                        <strong><?= VistaMercado::e($empresa->getNombre()) ?></strong>
                        <small>
                            <?php if (!$empresa->isActiva()): ?>💥 En quiebra
                            <?php elseif ($r): ?>🏷️ <?= $r['precio'] ?> € · <?= VistaMercado::num($r['unidades'], 0) ?> unidades · 💶 <?= VistaMercado::euros($r['caja']) ?>
                            <?php else: ?>🏷️ <?= $empresa->getPrecio() ?> € · 💶 <?= VistaMercado::euros($empresa->getCaja()) ?><?php endif; ?>
                        </small>
                    </div>
                    <span class="cuota-grande"><?= VistaMercado::num($empresa->getCuota()) ?> %</span>
                    <?= $empresa->getCuotaAnterior() === null ? '' : VistaMercado::flecha($empresa->getCuota() - $empresa->getCuotaAnterior(), true, ' pts') ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="tarjeta">
        <h2>Evolución</h2>
        <?php foreach ($evolucion as $fila): ?>
            <p class="evolucion-titulo"><?= VistaMercado::e($fila['nombre']) ?></p>
            <div class="barra-cuotas">
                <?php foreach ($fila['cuotas'] as $codigo => $cuota): if ($cuota > 0): ?>
                    <span style="width:<?= round($cuota, 2) ?>%;background:<?= VistaMercado::e(EMPRESAS[$codigo]['color']) ?>">
                        <?= $cuota >= 8 ? VistaMercado::num($cuota) . ' %' : '' ?></span>
                <?php endif; endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
</main>
<?php
VistaMercado::pie();
