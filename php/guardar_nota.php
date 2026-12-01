<?php
// Guarda la nota de un problema PROPIO. Solo acepta POST con el token CSRF de la sesión.
require __DIR__ . '/auth.php';
require __DIR__ . '/problemas.php';

$usuario = usuario_actual();
if ($usuario === null) {
    header('Location: ../login.php');   // este archivo está dentro de php/
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verificar_csrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    die('Petición no válida.');
}

$id = (int)($_POST['id'] ?? 0);
$nota = is_string($_POST['nota'] ?? null) ? mb_substr(trim($_POST['nota']), 0, 500) : '';
actualizar_nota($id, $usuario['id'], $nota);

header('Location: ../problema.php?id=' . $id . '&nota=1');
exit;
