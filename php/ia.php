<?php
// Utilidades para hablar con la IA (DeepSeek). Lo usan leer.php (imagen) y resolver.php (texto).
require_once __DIR__ . '/config.php';

// Envía una respuesta JSON al navegador y termina.
function responder($datos, $codigo = 200)
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Comprobaciones comunes de leer.php y resolver.php. Devuelve [usuario, datos recibidos].
function recibir_peticion()
{
    $usuario = usuario_actual();
    if ($usuario === null) {
        responder(['ok' => false, 'mensaje' => 'Tu sesión expiró. Vuelve a iniciar sesión.'], 401);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
    }
    $entrada = json_decode(file_get_contents('php://input'), true);
    return [$usuario, is_array($entrada) ? $entrada : []];
}

// Máximo 1 petición a la IA por usuario cada 4 segundos.
function limitar_peticiones()
{
    if (time() - ($_SESSION['ultima_peticion_ia'] ?? 0) < 4) {
        responder(['ok' => false, 'mensaje' => 'Espera unos segundos antes de volver a intentarlo.'], 429);
    }
    $_SESSION['ultima_peticion_ia'] = time();
    session_write_close();   // libera la sesión: la llamada a la IA puede tardar
}

// Hace UNA llamada a DeepSeek. Devuelve [código HTTP, respuesta].
// $contenido es un texto, o una lista con imagen y texto.
function llamar_ia($contenido, $temperatura)
{
    $cuerpo = [
        'model'           => DEEPSEEK_MODELO,
        'messages'        => [['role' => 'user', 'content' => $contenido]],
        'response_format' => ['type' => 'json_object'],
        'temperature'     => $temperatura,
    ];
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . DEEPSEEK_API_KEY,
        ],
        CURLOPT_POSTFIELDS     => json_encode($cuerpo),
    ]);
    $respuesta = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$codigo, $respuesta];
}

// Pide algo a la IA, con un reintento si el servicio falla por un momento.
// Devuelve el JSON de la IA como arreglo. Si algo sale mal, responde con el error y termina.
function pedir_a_ia($contenido, $temperatura)
{
    set_time_limit(150);   // dos intentos de hasta 60 segundos
    [$codigo, $respuesta] = llamar_ia($contenido, $temperatura);
    if ($respuesta === false || $codigo === 429 || $codigo >= 500) {
        sleep(2);
        [$codigo, $respuesta] = llamar_ia($contenido, $temperatura);
    }

    if ($respuesta === false) {
        $error = 'No se pudo conectar con la IA. Revisa tu conexión a internet.';
    } elseif ($codigo === 401) {
        $error = 'La IA rechazó la API key. Revisa php/config.php.';
    } elseif ($codigo === 402) {
        $error = 'La cuenta de la IA se quedó sin saldo.';
    } elseif ($codigo !== 200) {
        $error = 'La IA no está disponible (HTTP ' . $codigo . '). Intenta de nuevo en unos segundos.';
    } else {
        // El texto de la respuesta está en choices[0].message.content
        $datos = json_decode($respuesta, true);
        $json = json_decode((string)($datos['choices'][0]['message']['content'] ?? ''), true);
        if (is_array($json)) {
            return $json;
        }
        $error = 'La IA devolvió una respuesta inesperada. Intenta de nuevo.';
    }
    responder(['ok' => false, 'mensaje' => $error]);
}
