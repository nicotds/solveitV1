<?php
// Imagen del pizarrón (PNG en base64) -> expresión escrita en texto. NO resuelve nada.
require __DIR__ . '/auth.php';
require __DIR__ . '/ia.php';
require __DIR__ . '/imagen.php';
require __DIR__ . '/validar.php';

[$usuario, $entrada] = recibir_peticion();

// --- 1. Validar la imagen ---
[$imagen, $errorImagen] = decodificar_png_dataurl($entrada['imagen'] ?? '');
if ($imagen === null) {
    responder(['ok' => false, 'mensaje' => $errorImagen], 400);
}
limitar_peticiones();

// --- 2. Pedir a la IA que transcriba ---
$prompt = <<<'TXT'
Eres un lector de matemática escrita a mano. Mira la imagen de un pizarrón digital.

Tu único trabajo es TRANSCRIBIR lo escrito. NO lo resuelvas ni lo corrijas.

1. Decide si hay una expresión matemática legible: una operación aritmética o una ecuación
   de una variable. Si el lienzo está vacío, son garabatos, hay dibujos que no son matemática,
   o es tan ambiguo que no se puede leer, responde con "legible": false.
2. Si es legible, transcríbela con esta sintaxis exacta:
   - números y decimales con punto
   - la variable es x
   - operadores: + - * / ^
   - multiplicación SIEMPRE con * (escribe 2*x, no 2x)
   - paréntesis ( )
   - raíz cuadrada: sqrt(...)
   - fracciones con / y paréntesis
3. Si algún símbolo es dudoso (por ejemplo un "+" que podría ser "×"), elige la lectura más
   probable y descríbelo en "dudas".

Responde SOLO con JSON válido, sin texto adicional:
{"legible": true, "expresion": "2*x+3=11", "dudas": ["el tercer símbolo podría ser + o ×"]}
("dudas" es una lista vacía si no hay dudas.)
Si no es legible: {"legible": false, "motivo": "explicación breve y amable en español"}
TXT;

$lectura = pedir_a_ia([
    ['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,' . $imagen['base64']]],
    ['type' => 'text', 'text' => $prompt],
], 0.1);

// --- 3. No legible ---
if (empty($lectura['legible'])) {
    $motivo = is_string($lectura['motivo'] ?? null) ? $lectura['motivo'] : 'No se pudo leer lo escrito.';
    responder(['ok' => false, 'mensaje' => $motivo . ' Intenta escribirlo más grande y claro.']);
}

// --- 4. Limpiar y validar lo que leyó la IA ---
$expresion = limpiar_expresion($lectura['expresion'] ?? '');
// Por si la IA devolvió símbolos especiales en vez de la sintaxis pedida
$expresion = strtr($expresion, ['×' => '*', '·' => '*', '÷' => '/', '−' => '-', '–' => '-', 'X' => 'x',
    '²' => '^2', '³' => '^3', '√' => 'sqrt', ',' => '.']);

if (!expresion_valida($expresion)) {
    responder(['ok' => false, 'mensaje' => 'No pude interpretar lo escrito como una operación o ecuación básica. '
        . 'Intenta de nuevo o escríbela con el teclado.']);
}

$dudas = is_array($lectura['dudas'] ?? null) ? array_values(array_filter($lectura['dudas'], 'is_string')) : [];
responder(['ok' => true, 'expresion' => $expresion, 'dudas' => $dudas]);
