<?php
require __DIR__ . '/php/auth.php';

if (usuario_actual()) { header('Location: index.php'); exit; }

$error = '';
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $clave  = $_POST['clave'] ?? '';
    $clave2 = $_POST['clave2'] ?? '';

    // Validaciones
    if ($nombre === '' || mb_strlen($nombre) > 80) {
        $error = 'Escribe tu nombre (máximo 80 caracteres).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $error = 'El correo no es válido.';
    } elseif (strlen($clave) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($clave !== $clave2) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $bd = conectar_bd();

        // ¿Ya existe ese correo?
        $consulta = $bd->prepare('SELECT id FROM usuarios WHERE email = ?');
        $consulta->bind_param('s', $email);
        $consulta->execute();
        if ($consulta->get_result()->num_rows > 0) {
            $error = 'Ese correo ya está registrado.';
        } else {
            // Guardar con la contraseña cifrada (nunca en texto plano)
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $insertar = $bd->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
            $insertar->bind_param('sss', $nombre, $email, $hash);
            $insertar->execute();

            iniciar_sesion_usuario($bd->insert_id, $nombre);
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt — Registro</title>
<link rel="stylesheet" href="css/estilos.css">
</head>
<body class="acceso">
  <main class="tarjeta">
    <div class="marca">SolveIt</div>
    <h1>Crear cuenta</h1>
    <p class="subtitulo">Resuelve ecuaciones y guarda tu historial.</p>

    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>

    <form method="post">
      <label for="nombre">Nombre</label>
      <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" required maxlength="80" autocomplete="name">

      <label for="email">Correo</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="120" autocomplete="email">

      <label for="clave">Contraseña (mínimo 6 caracteres)</label>
      <div class="campo-clave">
        <input type="password" id="clave" name="clave" required minlength="6" autocomplete="new-password">
        <button type="button" class="ver-clave" data-campo="clave">Ver</button>
      </div>

      <label for="clave2">Repite la contraseña</label>
      <div class="campo-clave">
        <input type="password" id="clave2" name="clave2" required minlength="6" autocomplete="new-password">
        <button type="button" class="ver-clave" data-campo="clave2">Ver</button>
      </div>
      <!-- Ayuda en vivo (js/acceso.js). La validación de verdad la hace PHP -->
      <p id="notaClaves" class="ayuda" aria-live="polite"></p>

      <button type="submit">Registrarme</button>
    </form>

    <p class="cambio">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
  </main>

  <script src="js/acceso.js"></script>
</body>
</html>
