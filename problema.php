<?php
// Ver un problema guardado (?id=) y editar su nota. Solo se abre si es del usuario en sesión.
require __DIR__ . '/php/auth.php';
require __DIR__ . '/php/barra.php';
require __DIR__ . '/php/problemas.php';
requerir_login();
$usuario = usuario_actual();

$fila = obtener_problema((int)($_GET['id'] ?? 0), $usuario['id']);   // filtra por dueño
$datosJson = 'null';

if ($fila === null) {
    http_response_code(404);
} else {
    // Datos para el JavaScript, escapados para que no puedan cerrar la etiqueta <script>
    $datosJson = json_encode([
        'expresion' => $fila['expresion'],
        'resultado' => $fila['resultado'],
        'pasos'     => json_decode($fila['pasos_json'], true) ?: [],
        'resumen'   => $fila['resumen'],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt — Problema</title>
<link rel="stylesheet" href="lib/katex/katex.min.css">
<link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <?php barra_superior($usuario, 'problema'); ?>

  <main class="contenido">
    <a class="volver" href="historial.php"><?= icono('volver') ?> Volver al historial</a>

    <?php if ($fila === null): ?>
      <div class="panel vacio">No encontramos ese problema. Puede que ya lo hayas borrado.</div>
    <?php else: ?>
      <h2>Problema guardado</h2>
      <p class="ayuda">Resuelto el <?= e(date('d/m/Y H:i', strtotime($fila['creado_en']))) ?></p>
      <?php if (isset($_GET['nota'])): ?><p class="exito">Nota guardada.</p><?php endif; ?>

      <div class="panel">
        <div id="exprProblema" class="vista-katex"></div>
        <?php if ($fila['imagen_ruta']): ?>
          <details>
            <summary>Ver lo que escribiste en el pizarrón</summary>
            <img class="vista" src="<?= e($fila['imagen_ruta']) ?>" alt="Lo escrito en el pizarrón">
          </details>
        <?php endif; ?>
      </div>

      <?php require __DIR__ . '/php/parcial_solucion.php'; ?>

      <section class="panel">
        <h2>Mi nota</h2>
        <form method="post" action="php/guardar_nota.php">
          <input type="hidden" name="id" value="<?= (int)$fila['id'] ?>">
          <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
          <label for="nota">Escribe algo para recordar sobre este problema:</label>
          <textarea id="nota" name="nota" rows="3" maxlength="500"><?= e($fila['nota']) ?></textarea>
          <button type="submit">Guardar nota</button>
        </form>
      </section>

      <div class="fila-botones pie">
        <a class="boton" href="index.php?e=<?= e(rawurlencode($fila['expresion'])) ?>">Resolver de nuevo</a>
        <form method="post" action="php/borrar.php"
              onsubmit="return confirm('¿Borrar este problema? No se puede deshacer.');">
          <input type="hidden" name="id" value="<?= (int)$fila['id'] ?>">
          <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
          <button class="herr peligro" type="submit">Borrar</button>
        </form>
      </div>
    <?php endif; ?>
  </main>

  <script src="lib/katex/katex.min.js"></script>
  <script src="js/solucion.js"></script>
  <script>
    const DATOS = <?= $datosJson ?>;
    if (DATOS) {
      renderKatex(document.getElementById('exprProblema'), aLatex(DATOS.expresion), true);
      mostrarSolucion(DATOS);
    }
  </script>
</body>
</html>
