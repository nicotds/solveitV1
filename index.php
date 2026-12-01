<?php
// Página principal (protegida): pizarrón -> lectura con IA -> confirmación -> solución.
require __DIR__ . '/php/auth.php';
require __DIR__ . '/php/barra.php';
requerir_login();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt</title>
<link rel="stylesheet" href="lib/katex/katex.min.css">
<link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <?php barra_superior(usuario_actual(), 'pizarron'); ?>

  <main class="contenido">
    <h2>1. Escribe tu operación o ecuación</h2>

    <div class="tablero">
      <div class="herramientas">
        <button id="btnLapiz" class="herr"><?= icono('lapiz') ?> Lápiz</button>
        <button id="btnBorrador" class="herr"><?= icono('borrador') ?> Borrador</button>
        <button id="btnDeshacer" class="herr"><?= icono('deshacer') ?> Deshacer</button>
        <button id="btnLimpiar" class="herr peligro"><?= icono('limpiar') ?> Limpiar</button>
      </div>

      <!-- Las líneas guía van en el CSS de este contenedor, NO dentro del canvas -->
      <div class="marco-pizarron">
        <canvas id="lienzo" width="800" height="350"></canvas>
      </div>

      <div class="acciones">
        <button id="btnLeer">Leer</button>
        <button id="btnTeclado" class="herr"><?= icono('teclado') ?> Escribirla con el teclado</button>
      </div>
    </div>
    <p id="avisoLectura" class="error" role="alert" hidden></p>

    <!-- Paso de confirmación: la IA solo propone, el usuario decide -->
    <section id="panelConfirmar" class="panel" hidden>
      <h2>2. Revisa la expresión</h2>
      <div id="cajaDudas" class="dudas" hidden>
        <strong>Revisa estos puntos:</strong>
        <ul id="listaDudas"></ul>
      </div>
      <label for="campoExpresion">Si algo está mal, corrígelo aquí:</label>
      <input type="text" id="campoExpresion" autocomplete="off" spellcheck="false" placeholder="Ejemplo: 2*x+3=11">
      <p id="errorCampo" class="error" hidden></p>
      <div id="vistaPrevia" class="vista-katex"></div>
      <p class="ayuda">Usa <code>*</code> para multiplicar, <code>/</code> para dividir, <code>^</code> para potencias y <code>sqrt(…)</code> para raíces.</p>
      <button id="btnResolver" disabled>Resolver</button>
      <p id="avisoResolver" class="error" role="alert" hidden></p>
    </section>

    <?php require __DIR__ . '/php/parcial_solucion.php'; ?>
  </main>

  <script src="lib/katex/katex.min.js"></script>
  <script src="js/solucion.js"></script>
  <script src="js/pizarron.js"></script>
  <script src="js/solver.js"></script>
</body>
</html>
