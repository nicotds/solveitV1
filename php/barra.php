<?php
require_once __DIR__ . '/iconos.php';

// Barra superior de las páginas con sesión. $actual: 'pizarron' | 'historial' | 'problema'
function barra_superior($usuario, $actual)
{
    ?>
    <header class="barra"><div class="barra-in">
      <a class="marca" href="index.php">SolveIt</a>
      <nav>
        <a href="index.php" class="<?= $actual === 'pizarron' ? 'activo' : '' ?>">Pizarrón</a>
        <a href="historial.php" class="<?= $actual === 'historial' ? 'activo' : '' ?>">Historial</a>
      </nav>
      <span class="usuario">
        <span class="avatar" aria-hidden="true"><?= e(mb_substr($usuario['nombre'], 0, 1)) ?></span>
        <span class="nombre"><?= e($usuario['nombre']) ?></span>
        <a href="logout.php">Salir</a>
      </span>
    </div></header>
    <?php
}
