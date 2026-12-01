<?php
// Acceso a la tabla "problemas" (CRUD). Todas las consultas usan sentencias preparadas
// y filtran por usuario_id: cada quien solo ve y cambia lo suyo.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/imagen.php';

// CREATE: guarda un problema resuelto. Devuelve el id nuevo.
function guardar_problema($usuarioId, $s, $imagenRuta)
{
    $bd = conectar_bd();
    $pasosJson = json_encode($s['pasos'], JSON_UNESCAPED_UNICODE);
    $q = $bd->prepare('INSERT INTO problemas (usuario_id, expresion, tipo, resultado, pasos_json, resumen, imagen_ruta)
                       VALUES (?, ?, ?, ?, ?, ?, ?)');
    $q->bind_param('issssss', $usuarioId, $s['expresion'], $s['tipo'], $s['resultado'], $pasosJson,
                   $s['resumen'], $imagenRuta);
    $q->execute();
    return $bd->insert_id;
}

// READ: los 200 problemas más recientes del usuario.
function listar_problemas($usuarioId)
{
    $q = conectar_bd()->prepare('SELECT id, expresion, tipo, resultado, nota, creado_en
                                 FROM problemas WHERE usuario_id = ? ORDER BY id DESC LIMIT 200');
    $q->bind_param('i', $usuarioId);
    $q->execute();
    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

// READ: cuántos problemas hay en total y de cada tipo.
function contar_problemas($usuarioId)
{
    $q = conectar_bd()->prepare("SELECT COUNT(*) AS total,
                                        COALESCE(SUM(tipo = 'ecuacion'), 0) AS ecuaciones,
                                        COALESCE(SUM(tipo = 'operacion'), 0) AS operaciones
                                 FROM problemas WHERE usuario_id = ?");
    $q->bind_param('i', $usuarioId);
    $q->execute();
    return $q->get_result()->fetch_assoc();
}

// READ: un problema, SOLO si pertenece al usuario; si no, null.
function obtener_problema($id, $usuarioId)
{
    $q = conectar_bd()->prepare('SELECT * FROM problemas WHERE id = ? AND usuario_id = ?');
    $q->bind_param('ii', $id, $usuarioId);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
}

// UPDATE: cambia la nota de un problema propio.
function actualizar_nota($id, $usuarioId, $nota)
{
    $q = conectar_bd()->prepare('UPDATE problemas SET nota = ? WHERE id = ? AND usuario_id = ?');
    $q->bind_param('sii', $nota, $id, $usuarioId);
    $q->execute();
}

// DELETE: borra un problema propio y su imagen del disco. Devuelve true si borró algo.
function borrar_problema($id, $usuarioId)
{
    $problema = obtener_problema($id, $usuarioId);
    if ($problema === null) {
        return false;
    }
    $q = conectar_bd()->prepare('DELETE FROM problemas WHERE id = ? AND usuario_id = ?');
    $q->bind_param('ii', $id, $usuarioId);
    $q->execute();
    borrar_png_pizarron($problema['imagen_ruta']);
    return true;
}
