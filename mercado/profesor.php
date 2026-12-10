<?php
// Panel del profesor de Mercado en juego: crear partida, generar empresas, empezar, eventos,
// cerrar ronda y terminar. Esta pantalla es también la pared de INDICADORES.
require __DIR__ . '/config.php';
$almacen = new Almacen(ARCHIVO_PARTIDA, 'PartidaMercado');
SimuladorMercado::comprobarTiempo($almacen);

// =====================================================================
//  ACCIONES (POST). Después de cada una se redirige (así recargar no repite la acción)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'entrar') {
        header('Location: profesor.php' . (Sesion::entrar($_POST['password'] ?? '') ? '' : '?error=1'));
        exit;
    }
    if (!Sesion::esProfe()) {
        header('Location: profesor.php');
        exit;
    }

    switch ($accion) {
        case 'salir':
            Sesion::salir();
            header('Location: ../index.php');
            exit;

        case 'crear':
            $almacen->modificar(function ($partida) {
                return PartidaMercado::crear();
            });
            break;

        case 'generar':
            // La misma pestaña acaba en el panel de la empresa
            $codigo = $_POST['empresa'] ?? '';
            $token = $almacen->modificar(function ($partida) use ($codigo) {
                return ($partida && !$partida->estaTerminada()) ? $partida->generarToken($codigo) : null;
            });
            if ($token) {
                header('Location: empresa.php?t=' . $token);
                exit;
            }
            break;

        case 'empezar':
            $almacen->modificar(function ($partida) {
                if ($partida && $partida->estaPreparando()) {
                    $partida->empezar();
                }
            });
            break;

        case 'evento':
            $codigo = $_POST['evento'] ?? null;
            $almacen->modificar(function ($partida) use ($codigo) {
                if ($partida && !$partida->estaTerminada()) {
                    $partida->setEventoPendiente($codigo);
                }
            });
            break;

        case 'cerrar':
            $almacen->modificar(function ($partida) {
                if ($partida) {
                    SimuladorMercado::cerrarRonda($partida);
                }
            });
            break;

        case 'terminar':
            $almacen->modificar(function ($partida) {
                if ($partida) {
                    $partida->setEstado(PartidaMercado::TERMINADA);
                }
            });
            header('Location: resumen.php');
            exit;
    }
    header('Location: profesor.php');
    exit;
}

// =====================================================================
//  PANTALLAS (GET)
// =====================================================================
if (!Sesion::esProfe()) {
    VistaMercado::paginaLogin('mercado', isset($_GET['error']), 'centrado tema-mercado');
    exit;
}

$partida = $almacen->leer();

// ---- Sin partida o partida terminada: crear una nueva ----
if (!$partida || $partida->estaTerminada()) {
    VistaMercado::cabecera('Profesor · Mercado en juego', 0, 'centrado tema-mercado');
    ?>
    <div class="tarjeta login">
        <div class="icono-juego">📈</div>
        <h1>Mercado en juego</h1>
        <p>Cuatro empresas de electrodomésticos inteligentes se disputan el mismo mercado durante
           <?= RONDAS ?> rondas de <?= TIEMPO_RONDA / 60 ?> minutos. Gana quien acabe con más cuota sin quebrar.</p>
        <form method="post">
            <input type="hidden" name="accion" value="crear">
            <button class="boton principal grande">Crear partida</button>
        </form>
        <?php if ($partida): ?>
            <p><a class="boton" href="resumen.php">Ver el resumen de la última partida</a></p>
        <?php endif; ?>
        <p><a href="../index.php">← Elegir otro juego</a></p>
        <form method="post">
            <input type="hidden" name="accion" value="salir">
            <button class="boton enlace">Cerrar sesión</button>
        </form>
    </div>
    <?php
    VistaMercado::pie();
    exit;
}

// ---- Partida en preparación o en juego ----
$evento = $partida->getEventoPendiente();
$confirmarFin = isset($_GET['confirmar']);
VistaMercado::cabecera('Indicadores · Ronda ' . $partida->getRonda(), $confirmarFin ? 0 : REFRESCO, 'tema-mercado');
?>
<header class="barra">
    <h1>📈 Mercado en juego</h1>
    <div class="anio">Ronda <strong><?= $partida->getRonda() ?></strong> / <?= RONDAS ?></div>
    <?= VistaMercado::tiempo($partida) ?>
    <nav>
        <a class="boton" href="../index.php">Juegos</a>
        <a class="boton" href="mercado.php">📊 Abrir mercado</a>
        <a class="boton" href="noticias.php">📰 Abrir noticias</a>
    </nav>
</header>

<main class="contenido">
    <?php if ($partida->estaPreparando()): ?>
        <section class="tarjeta empezar">
            <div>
                <h2>Preparando la partida</h2>
                <p>Genera las empresas que vayan a jugar y, cuando estén listas, empieza la ronda 1.
                   El reloj de <?= TIEMPO_RONDA / 60 ?> minutos arranca al pulsar el botón.</p>
            </div>
            <form method="post">
                <input type="hidden" name="accion" value="empezar">
                <button class="boton principal grande">▶ Empezar ronda 1</button>
            </form>
        </section>
    <?php endif; ?>

    <section class="paises">
        <?php foreach ($partida->getEmpresas() as $codigo => $empresa):
            $confirmada = $partida->getDecision($codigo)->isConfirmada(); ?>
            <article class="tarjeta pais empresa-tarjeta <?= $confirmada ? 'confirmado' : '' ?> <?= $empresa->isActiva() ? '' : 'quebrada' ?>"
                     style="<?= VistaMercado::e(VistaMercado::colores($empresa)) ?>">
                <div class="pais-cabecera">
                    <span class="punto grande" style="background:<?= VistaMercado::e($empresa->getColor()) ?>"></span>
                    <h2><?= VistaMercado::e($empresa->getNombre()) ?></h2>
                </div>

                <?php if (!$empresa->estaGenerada()): ?>
                    <p class="estado">Sin generar</p>
                    <form method="post">
                        <input type="hidden" name="accion" value="generar">
                        <input type="hidden" name="empresa" value="<?= VistaMercado::e($codigo) ?>">
                        <button class="boton principal">Generar empresa</button>
                    </form>
                <?php else: ?>
                    <p class="estado">
                        <?php if (!$empresa->isActiva()): ?>💥 En quiebra
                        <?php elseif ($partida->estaPreparando()): ?>✔ Lista
                        <?php elseif ($confirmada): ?>✔ Ha confirmado
                        <?php else: ?>⏳ Decidiendo…<?php endif; ?>
                    </p>
                    <a class="boton pequeno" href="empresa.php?t=<?= VistaMercado::e($empresa->getToken()) ?>">Abrir de nuevo</a>
                <?php endif; ?>

                <?= VistaMercado::indicadores($empresa) ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="tarjeta">
        <h2>Evento de la ronda</h2>
        <?php if ($evento): ?>
            <div class="evento-elegido">
                <span class="icono-grande"><?= $evento->getIcono() ?></span>
                <div>
                    <strong><?= VistaMercado::e($evento->getNombre()) ?></strong>
                    <p><?= VistaMercado::e($evento->getDescripcion()) ?></p>
                    <p class="nota">Favorece <?= VistaMercado::e($evento->getFavorece()) ?>. Se aplicará al cerrar la ronda <?= $partida->getRonda() ?>.</p>
                </div>
                <form method="post">
                    <input type="hidden" name="accion" value="evento">
                    <input type="hidden" name="evento" value="">
                    <button class="boton">Quitar evento</button>
                </form>
            </div>
        <?php else: ?>
            <p class="nota">Opcional. Lánzalo al principio de la ronda para que las empresas lo vean antes de decidir.</p>
            <div class="eventos">
                <?php foreach (EventoMercado::todos() as $e): ?>
                    <form method="post">
                        <input type="hidden" name="accion" value="evento">
                        <input type="hidden" name="evento" value="<?= VistaMercado::e($e->getCodigo()) ?>">
                        <button class="boton evento" title="<?= VistaMercado::e($e->getDescripcion()) ?>">
                            <span class="icono-grande"><?= $e->getIcono() ?></span>
                            <?= VistaMercado::e($e->getNombre()) ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($partida->estaJugando()): ?>
        <section class="tarjeta acciones">
            <form method="post">
                <input type="hidden" name="accion" value="cerrar">
                <button class="boton principal grande">⏭️ Cerrar ronda <?= $partida->getRonda() ?><?= $partida->esUltimaRonda() ? ' y terminar' : '' ?></button>
            </form>
            <p class="nota">La ronda se cierra sola cuando todas las empresas confirman o cuando se acaba el tiempo.
               Este botón la cierra ya: quien no haya confirmado mantiene su precio, sin invertir ni pedir préstamo.</p>

            <?php if ($confirmarFin): ?>
                <div class="aviso malo">
                    <p><strong>¿Terminar la partida ahora?</strong> Se mostrará el resumen y ya no se podrá seguir jugando.</p>
                    <form method="post" class="en-linea">
                        <input type="hidden" name="accion" value="terminar">
                        <button class="boton peligro">Sí, terminar</button>
                    </form>
                    <a class="boton" href="profesor.php">Cancelar</a>
                </div>
            <?php else: ?>
                <a class="boton peligro" href="profesor.php?confirmar=1">🏁 Terminar partida</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<?php
VistaMercado::pie();
