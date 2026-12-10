<?php
// Entrada de la web: elegir juego. Después cada juego pide la contraseña del profesor.
require __DIR__ . '/config.php';

Vista::cabecera('Elige juego', 0, 'centrado', '');
?>
<div class="elegir-juego">
    <h1>¿A qué vamos a jugar?</h1>
    <div class="juegos">
        <?php foreach (JUEGOS as $carpeta => $juego): ?>
            <a class="tarjeta juego juego-<?= Vista::e($carpeta) ?>" href="<?= Vista::e($carpeta) ?>/profesor.php">
                <span class="icono-juego"><?= $juego['icono'] ?></span>
                <strong><?= Vista::e($juego['nombre']) ?></strong>
                <span><?= Vista::e($juego['descripcion']) ?></span>
                <small><?= Vista::e($juego['materia']) ?></small>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php
Vista::pie();
