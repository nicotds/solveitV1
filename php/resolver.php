<?php
// Expresión confirmada por el usuario -> solución paso a paso (IA) + guardado en el historial.
require __DIR__ . '/auth.php';
require __DIR__ . '/ia.php';
require __DIR__ . '/validar.php';
require __DIR__ . '/problemas.php';

[$usuario, $entrada] = recibir_peticion();

// --- 1. Validar la expresión ANTES de gastar una llamada a la IA ---
$expresion = limpiar_expresion($entrada['expresion'] ?? '');
if (!expresion_valida($expresion)) {
    responder(['ok' => false, 'mensaje' => 'La expresión está vacía o tiene caracteres no permitidos.'], 400);
}
limitar_peticiones();

// --- 2. Pedir la solución a la IA ---
$prompt = <<<TXT
Eres un profesor de matemática paciente. Resuelve esto: $expresion

Reglas:
- Solo operaciones aritméticas y ecuaciones de una variable (lineales o cuadráticas simples).
- Si está fuera de ese alcance, está mal escrito o no se puede calcular (por ejemplo, una
  división entre cero), responde {"soportado": false, "motivo": "explicación breve"}.
- Una ecuación sin solución real o con infinitas soluciones SÍ está soportada: explícalo en los pasos.
- Explica cada paso de forma sencilla, para quien empieza.
- Revisa el resultado antes de responder.
- "resultado" es texto simple, sin LaTeX (por ejemplo "x = 4", "x = 2 y x = 3", "20" o
  "No tiene solución real").
- En "latex" de cada paso usa LaTeX válido, sin signos de dólar.
- Todo el texto en español. "titulo", "explicacion" y "resumen" son texto simple, sin LaTeX.

Responde SOLO con JSON válido, sin texto adicional:
{
  "soportado": true,
  "resultado": "x = 4",
  "pasos": [
    {"titulo": "Restar 3 en ambos lados", "latex": "2x = 8", "explicacion": "..."},
    {"titulo": "Dividir entre 2", "latex": "x = 4", "explicacion": "..."}
  ],
  "resumen": "una frase final"
}
TXT;

$ia = pedir_a_ia($prompt, 0.2);

if (empty($ia['soportado'])) {
    $motivo = is_string($ia['motivo'] ?? null) ? $ia['motivo'] : 'No se puede resolver.';
    responder(['ok' => false, 'mensaje' => $motivo . ' (SolveIt resuelve operaciones y ecuaciones de una variable.)']);
}

// --- 3. Limpiar la respuesta (viene de fuera: se fuerza a texto y se recorta) ---
function texto_corto($valor, $largo)
{
    return is_scalar($valor) ? mb_substr((string)$valor, 0, $largo) : '';
}

$pasos = [];
foreach (array_slice(is_array($ia['pasos'] ?? null) ? $ia['pasos'] : [], 0, 15) as $p) {
    if (!is_array($p)) continue;
    $pasos[] = [
        'titulo'      => texto_corto($p['titulo'] ?? '', 150),
        'latex'       => texto_corto($p['latex'] ?? '', 300),
        'explicacion' => texto_corto($p['explicacion'] ?? '', 600),
    ];
}

$solucion = [
    'expresion' => $expresion,
    'tipo'      => tipo_expresion($expresion),
    'resultado' => texto_corto($ia['resultado'] ?? '', 250),
    'pasos'     => $pasos,
    'resumen'   => texto_corto($ia['resumen'] ?? '', 300),
];
if ($solucion['resultado'] === '' || !$pasos) {
    responder(['ok' => false, 'mensaje' => 'La IA devolvió una solución incompleta. Intenta de nuevo.']);
}

// --- 4. Guardar en el historial (si algo falla, la solución igual se muestra) ---
$id = null;
$imagenRuta = null;
try {
    [$imagen] = decodificar_png_dataurl($entrada['imagen'] ?? '');   // null si se usó el teclado
    if ($imagen !== null) {
        $imagenRuta = guardar_png_pizarron($imagen['binario']);
    }
    $id = guardar_problema($usuario['id'], $solucion, $imagenRuta);
} catch (Throwable $error) {
    borrar_png_pizarron($imagenRuta);
}

responder(['ok' => true, 'id' => $id] + $solucion);
