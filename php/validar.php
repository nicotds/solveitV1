<?php
// Validación de la expresión. La usan leer.php y resolver.php.

// Quita los espacios.
function limpiar_expresion($texto)
{
    return preg_replace('/\s+/', '', is_string($texto) ? $texto : '');
}

// ¿Solo tiene lo permitido? (dígitos, x, + - * / ^ ( ) . = y la palabra sqrt)
function expresion_valida($expresion)
{
    if ($expresion === '' || strlen($expresion) > 100) return false;
    if (substr_count($expresion, '=') > 1) return false;
    $sinSqrt = str_replace('sqrt', '', $expresion);
    return preg_match('/^[0-9x+\-*\/^().=]+$/', $sinSqrt) === 1;
}

// Una expresión con "=" es una ecuación; si no, es una operación.
function tipo_expresion($expresion)
{
    return strpos($expresion, '=') !== false ? 'ecuacion' : 'operacion';
}
