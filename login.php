<?php
require __DIR__ . '/php/auth.php';

if (usuario_actual()) { header('Location: index.php'); exit; }

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $clave = $_POST['clave'] ?? '';

    $consulta = conectar_bd()->prepare('SELECT id, nombre, password_hash FROM usuarios WHERE email = ?');
    $consulta->bind_param('s', $email);
    $consulta->execute();
    $usuario = $consulta->get_result()->fetch_assoc();

    // Mismo mensaje si falla el correo o la contraseña (no revela cuál está mal)
    if ($usuario && password_verify($clave, $usuario['password_hash'])) {
        iniciar_sesion_usuario($usuario['id'], $usuario['nombre']);
        header('Location: index.php');
        exit;
    }
    $error = 'Correo o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt — Iniciar sesión</title>
<link rel="stylesheet" href="css/estilos.css">
</head>
<body class="acceso">
  <main class="tarjeta">
    <div class="marca">SolveIt</div>
    <h1>Iniciar sesión</h1>
    <p class="subtitulo">Entra para resolver tus ecuaciones.</p>

    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>

    <form method="post">
      <label for="email">Correo</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">

      <label for="clave">Contraseña</label>
      <div class="campo-clave">
        <input type="password" id="clave" name="clave" required autocomplete="current-password">
        <button type="button" class="ver-clave" data-campo="clave">Ver</button>
      </div>

      <button type="submit">Entrar</button>
    </form>

    <p class="cambio">¿No tienes cuenta? <a href="registro.php">Crear cuenta</a></p>
  </main>

  <script src="js/acceso.js"></script>
</body>
</html>
