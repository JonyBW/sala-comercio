<?php
// Panel de una empresa. Se abre con el enlace que genera el profesor: empresa.php?t=CODIGO
// Todo está en una sola página (situación, informe, activos y decisiones): no hay que pasar de pantalla.
//   - El panel NO se recarga solo, para no perder lo que se está moviendo.
//   - Tras confirmar: pantalla de espera que SÍ se recarga hasta que se cierra la ronda.
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'PartidaMercado');
SimuladorMercado::comprobarTiempo($almacen);

$token = (string) ($_GET['t'] ?? '');
$enlace = 'empresa.php?t=' . urlencode($token);

// =====================================================================
//  ACCIONES (POST)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $rondaFormulario = (int) ($_POST['ronda'] ?? 0);

    $aviso = $almacen->modificar(function ($partida) use ($token, $accion, $rondaFormulario) {
        if (!$partida || !$partida->estaJugando()) {
            return null;
        }
        $empresa = $partida->getEmpresaPorToken($token);
        if (!$empresa || !$empresa->isActiva()) {
            return null;
        }
        // Si la ronda se cerró mientras decidían, no se guarda (era para una ronda que ya pasó)
        if ($rondaFormulario !== $partida->getRonda()) {
            return 'cerrada';
        }
        $decision = $partida->getDecision($empresa->getCodigo());

        if ($accion === 'confirmar') {
            $decision->setDesdeFormulario($_POST, $empresa->getPrestamoMaximo());
            // No se puede invertir más dinero del que se tiene (caja + préstamo)
            if ($decision->getTotalInversion() > $empresa->getCaja() + $decision->getPrestamoEuros()) {
                $decision->setConfirmada(false);
                return 'dinero';
            }
            $decision->setConfirmada(true);
            if ($partida->todosConfirmados()) {
                SimuladorMercado::cerrarRonda($partida);   // era la última: se cierra la ronda
            }
        } elseif ($accion === 'modificar') {
            $decision->setConfirmada(false);
        }
        return null;
    });

    header('Location: ' . $enlace . ($aviso ? '&aviso=' . $aviso : ''));
    exit;
}

// =====================================================================
//  PANTALLAS (GET)
// =====================================================================
$partida = $almacen->leer();
$empresa = $partida ? $partida->getEmpresaPorToken($token) : null;

// ---- Enlace no válido ----
if (!$empresa) {
    VistaMercado::cabecera('Enlace no válido', 0, 'centrado tema-mercado');
    ?>
    <div class="tarjeta login">
        <h1>Enlace no válido</h1>
        <p>Este enlace no corresponde a ninguna empresa de la partida actual.
           Pide al profesor que vuelva a generar tu empresa.</p>
    </div>
    <?php
    VistaMercado::pie();
    exit;
}

$codigo = $empresa->getCodigo();
$decision = $partida->getDecision($codigo);
$evento = $partida->getEventoPendiente();
$colores = VistaMercado::colores($empresa);
$ultima = $partida->getUltimaRondaCerrada();

// Aviso del evento (se usa en varias pantallas)
$avisoEvento = function () use ($evento, $partida) {
    if (!$evento) {
        return;
    }
    ?>
    <div class="aviso malo evento-elegido">
        <span class="icono-grande"><?= $evento->getIcono() ?></span>
        <div>
            <strong>⚠️ Esta ronda: <?= VistaMercado::e($evento->getNombre()) ?></strong>
            <p><?= VistaMercado::e($evento->getDescripcion()) ?></p>
            <p class="nota">Se aplicará al cerrar la ronda <?= $partida->getRonda() ?>. ¿Cambia algo vuestra decisión?</p>
        </div>
    </div>
    <?php
};

// ---- Partida terminada ----
if ($partida->estaTerminada()) {
    VistaMercado::cabecera('Partida terminada', 0, 'centrado tema-mercado empresa', '../', $colores);
    ?>
    <div class="tarjeta login">
        <span class="punto enorme" style="background:<?= VistaMercado::e($empresa->getColor()) ?>"></span>
        <h1>¡Partida terminada!</h1>
        <p><?= VistaMercado::e($empresa->getNombre()) ?> termina con el <strong><?= VistaMercado::num($empresa->getCuota()) ?> %</strong> del mercado.</p>
        <a class="boton principal" href="resumen.php">Ver resumen</a>
    </div>
    <?php
    VistaMercado::pie();
    exit;
}

// ---- Todavía no ha empezado ----
if ($partida->estaPreparando()) {
    VistaMercado::cabecera($empresa->getNombre() . ' · Esperando', REFRESCO, 'centrado tema-mercado empresa', '../', $colores);
    ?>
    <div class="tarjeta login">
        <span class="punto enorme" style="background:<?= VistaMercado::e($empresa->getColor()) ?>"></span>
        <h1><?= VistaMercado::e($empresa->getNombre()) ?></h1>
        <p>Sois el consejo de administración de esta empresa de electrodomésticos inteligentes.
           Empezáis con <?= VistaMercado::euros(CAJA_INICIAL) ?> y el 25 % del mercado.</p>
        <p class="nota">Esperando a que el profesor empiece la partida…</p>
    </div>
    <?php
    VistaMercado::pie();
    exit;
}

// ---- En quiebra: solo pueden mirar ----
if (!$empresa->isActiva()) {
    VistaMercado::cabecera($empresa->getNombre() . ' · En quiebra', REFRESCO, 'tema-mercado empresa', '../', $colores);
    ?>
    <header class="barra">
        <div class="pais-cabecera"><?= VistaMercado::punto($empresa) ?><h1><?= VistaMercado::e($empresa->getNombre()) ?></h1></div>
        <div class="anio">Ronda <strong><?= $partida->getRonda() ?></strong> / <?= RONDAS ?></div>
    </header>
    <main class="contenido estrecho">
        <p class="aviso malo">💥 Vuestra empresa ha quebrado. Ahora sois <strong>analistas</strong>: observad qué hacen las demás y por qué.</p>
        <section class="tarjeta"><h2>Qué os pasó</h2><?= VistaMercado::informe($empresa->getInforme()) ?></section>
    </main>
    <?php
    VistaMercado::pie();
    exit;
}

// ---- Ya ha confirmado: pantalla de espera ----
if ($decision->isConfirmada()) {
    VistaMercado::cabecera($empresa->getNombre() . ' · Esperando', REFRESCO, 'centrado tema-mercado empresa', '../', $colores);
    ?>
    <div class="tarjeta login">
        <span class="punto enorme" style="background:<?= VistaMercado::e($empresa->getColor()) ?>"></span>
        <h1>✔ Decisión enviada</h1>
        <p>Esperando al resto de empresas o a que se cierre la ronda <?= $partida->getRonda() ?>…</p>
        <?= VistaMercado::tiempo($partida) ?>
        <?php $avisoEvento(); ?>
        <div class="resumen-decision">
            <ul>
                <li>🏷️ Precio: <strong><?= $decision->getPrecio() ?> €</strong></li>
                <?php foreach (ACTIVOS as $clave => $datos): if ($decision->getInversionMiles($clave) > 0): ?>
                    <li><?= $datos['icono'] ?> <?= VistaMercado::e($datos['nombre']) ?>:
                        <strong><?= VistaMercado::euros($decision->getInversionEuros($clave)) ?></strong></li>
                <?php endif; endforeach; ?>
                <li>🏦 Préstamo: <strong><?= VistaMercado::euros($decision->getPrestamoEuros()) ?></strong></li>
            </ul>
        </div>
        <form method="post" action="<?= VistaMercado::e($enlace) ?>">
            <input type="hidden" name="accion" value="modificar">
            <input type="hidden" name="ronda" value="<?= $partida->getRonda() ?>">
            <button class="boton">Cambiar mi decisión</button>
        </form>
    </div>
    <?php
    VistaMercado::pie();
    exit;
}

// ---- Panel de la empresa ----
$prestamoMaximo = $empresa->getPrestamoMaximo();
$aviso = $_GET['aviso'] ?? '';
VistaMercado::cabecera($empresa->getNombre() . ' · Ronda ' . $partida->getRonda(), 0, 'tema-mercado empresa', '../', $colores);
?>
<header class="barra">
    <div class="pais-cabecera"><?= VistaMercado::punto($empresa) ?><h1><?= VistaMercado::e($empresa->getNombre()) ?></h1></div>
    <div class="anio">Ronda <strong><?= $partida->getRonda() ?></strong> / <?= RONDAS ?></div>
    <?= VistaMercado::tiempo($partida) ?>
</header>

<main class="contenido estrecho">
    <?php if ($aviso === 'cerrada'): ?>
        <p class="aviso malo">La ronda se cerró antes de que confirmarais. Mirad lo que ha pasado y decidid para esta ronda.</p>
    <?php elseif ($aviso === 'dinero'): ?>
        <p class="aviso malo">No os llega el dinero: queréis invertir <?= VistaMercado::euros($decision->getTotalInversion()) ?>
           y solo tenéis <?= VistaMercado::euros($empresa->getCaja() + $decision->getPrestamoEuros()) ?> (caja + préstamo).
           Invertid menos o pedid más préstamo.</p>
    <?php endif; ?>

    <?= VistaMercado::iframeFranja('aviso.php?t=' . urlencode($token)) ?>

    <?php if ($partida->esUltimaRonda()): ?>
        <p class="aviso">🏁 <strong>Última ronda.</strong> Las inversiones ya no tendrán tiempo de notarse y al final se devuelve toda la deuda.</p>
    <?php endif; ?>

    <section class="tarjeta">
        <h2>Cómo va vuestra empresa</h2>
        <?= VistaMercado::indicadores($empresa, true) ?>
    </section>

    <?php if ($ultima): ?>
        <section class="tarjeta">
            <h2>Qué pasó en la ronda <?= $ultima['ronda'] ?> y por qué</h2>
            <?= VistaMercado::informe($empresa->getInforme()) ?>
        </section>
    <?php endif; ?>

    <section class="tarjeta">
        <h2>Vuestros activos</h2>
        <p class="nota">Lo que invertís no se nota en el momento: marca y distribución tardan 1 ronda; innovación,
           eficiencia y barrera, 2. Cada 10.000 € es un nivel (máximo <?= NIVEL_MAXIMO ?>).</p>
        <?= VistaMercado::activos($empresa) ?>
    </section>

    <form method="post" action="<?= VistaMercado::e($enlace) ?>">
        <input type="hidden" name="accion" value="confirmar">
        <input type="hidden" name="ronda" value="<?= $partida->getRonda() ?>">

        <section class="tarjeta">
            <h2>🏷️ Precio de venta</h2>
            <p class="nota">Más barato atrae más clientes, pero cada unidad os deja menos margen.
               Fabricar cada unidad cuesta unos <?= COSTE_MATERIALES + COSTE_TRABAJO ?> €.</p>
            <div class="control">
                <label for="precio">Precio por unidad <span class="nota">(ahora: <?= $decision->getPrecio() ?> €)</span></label>
                <input type="range" id="precio" name="precio" min="<?= PRECIO_MINIMO ?>" max="<?= PRECIO_MAXIMO ?>" step="1"
                       value="<?= $decision->getPrecio() ?>">
                <div class="marcas"><?php for ($v = PRECIO_MINIMO; $v <= PRECIO_MAXIMO; $v += 10): ?><span><?= $v ?> €</span><?php endfor; ?></div>
            </div>
        </section>

        <section class="tarjeta">
            <h2>🏗️ Inversiones de esta ronda</h2>
            <p class="nota">Tenéis <?= VistaMercado::euros($empresa->getCaja()) ?> en caja. Lo que invirtáis en total no puede pasar
               de la caja más el préstamo que pidáis.</p>
            <?php foreach (ACTIVOS as $clave => $datos): ?>
                <div class="control">
                    <label for="in-<?= $clave ?>">
                        <?= $datos['icono'] ?> <?= VistaMercado::e($datos['nombre']) ?>
                        <span class="nota"><?= VistaMercado::e($datos['ayuda']) ?>
                            <?php if ($empresa->getActivo($clave) >= NIVEL_MAXIMO): ?><span class="etiqueta malo">ya al máximo</span><?php endif; ?>
                        </span>
                    </label>
                    <input type="range" id="in-<?= $clave ?>" name="inversion[<?= $clave ?>]" min="0" max="<?= INVERSION_MAXIMA ?>" step="1"
                           value="<?= $decision->getInversionMiles($clave) ?>">
                    <div class="marcas"><?php for ($v = 0; $v <= INVERSION_MAXIMA; $v += 5): ?><span><?= $v ?> mil €</span><?php endfor; ?></div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="tarjeta">
            <h2>🏦 Préstamo</h2>
            <p class="nota">Dinero ahora a cambio de pagar intereses cada ronda (ahora el <?= VistaMercado::num(MERCADO_NORMAL['interes'] * 100) ?> %).
               En la última ronda se devuelve toda la deuda. Deuda actual: <?= VistaMercado::euros($empresa->getDeuda()) ?>
               (máximo <?= VistaMercado::euros(DEUDA_MAXIMA) ?>).</p>
            <?php if ($prestamoMaximo > 0): ?>
                <div class="control">
                    <label for="prestamo">Pedir prestado <span class="nota">(hasta <?= VistaMercado::euros($prestamoMaximo * 1000) ?>)</span></label>
                    <input type="range" id="prestamo" name="prestamo" min="0" max="<?= $prestamoMaximo ?>" step="5"
                           value="<?= min($decision->getPrestamo(), $prestamoMaximo) ?>">
                    <div class="marcas"><span>0 €</span><span><?= VistaMercado::euros($prestamoMaximo * 500) ?></span><span><?= VistaMercado::euros($prestamoMaximo * 1000) ?></span></div>
                </div>
            <?php else: ?>
                <p class="etiqueta malo">Habéis llegado a la deuda máxima: no podéis pedir más.</p>
            <?php endif; ?>
        </section>

        <button class="boton principal grande ancho">✔ Confirmar decisiones de la ronda <?= $partida->getRonda() ?></button>
    </form>
</main>
<?php
VistaMercado::pie();
