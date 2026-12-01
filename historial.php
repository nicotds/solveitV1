<?php
// Historial: lista los problemas del usuario en sesión (y solo los suyos).
require __DIR__ . '/php/auth.php';
require __DIR__ . '/php/barra.php';
require __DIR__ . '/php/problemas.php';
requerir_login();
$usuario = usuario_actual();

$conteo = contar_problemas($usuario['id']);
$problemas = listar_problemas($usuario['id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt — Historial</title>
<link rel="stylesheet" href="lib/katex/katex.min.css">
<link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <?php barra_superior($usuario, 'historial'); ?>

  <main class="contenido">
    <h2>Mi historial</h2>

    <?php if (isset($_GET['borrado'])): ?><p class="exito">Problema borrado.</p><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><p class="error">No se pudo borrar ese problema.</p><?php endif; ?>

    <div class="estadisticas">
      <div><b><?= (int)$conteo['total'] ?></b><span>problemas</span></div>
      <div><b><?= (int)$conteo['ecuaciones'] ?></b><span>ecuaciones</span></div>
      <div><b><?= (int)$conteo['operaciones'] ?></b><span>operaciones</span></div>
    </div>

    <?php if (!$problemas): ?>
      <div class="panel vacio">
        Aún no has resuelto nada. <a href="index.php">Ve al pizarrón</a> y escribe tu primera ecuación.
      </div>
    <?php else: ?>
      <div class="panel tabla-scroll">
        <table class="tabla">
          <thead>
            <tr><th>Problema</th><th>Resultado</th><th>Tipo</th><th>Fecha</th><th>Nota</th><th>Acciones</th></tr>
          </thead>
          <tbody>
          <?php foreach ($problemas as $p): ?>
            <tr>
              <td><span class="expr" data-expr="<?= e($p['expresion']) ?>"><?= e($p['expresion']) ?></span></td>
              <td><?= e($p['resultado']) ?></td>
              <td><?= $p['tipo'] === 'ecuacion' ? 'Ecuación' : 'Operación' ?></td>
              <td><?= e(date('d/m/Y H:i', strtotime($p['creado_en']))) ?></td>
              <td class="nota"><?= $p['nota'] !== '' ? e($p['nota']) : '—' ?></td>
              <td>
                <div class="fila-botones">
                  <a class="boton herr" href="problema.php?id=<?= (int)$p['id'] ?>">Abrir</a>
                  <form method="post" action="php/borrar.php"
                        onsubmit="return confirm('¿Borrar este problema? No se puede deshacer.');">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                    <button class="herr peligro" type="submit">Borrar</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>

  <script src="lib/katex/katex.min.js"></script>
  <script src="js/solucion.js"></script>
  <script>renderizarExpresiones('.expr');</script>
</body>
</html>
