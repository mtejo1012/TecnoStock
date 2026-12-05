<?php
// Ejecutar: php tests/unit.php (no requiere MySQL).
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/inventory.php';
require __DIR__ . '/../app/web.php';
$pass = 0;
$fail = 0;

function test(string $name, callable $fn): void {
    global $pass, $fail;
    try {
        if (!$fn ()) throw new RuntimeException('Resultado inesperado');
        echo "OK | $name\n";
        $pass++;
    } catch (Throwable $e) {
        echo "FALLO | $name | {$e->getMessage()}\n";
        $fail++;
    }

}

function rejects(callable $fn): bool {
    try {
        $fn ();
        return false;
    } catch (DomainException $e) {
        return true;
    }

}

test('Entero cero válido', fn () => number(['stock' => '0'], 'stock') === 0);

test('Stock negativo rechazado', fn () => rejects(fn () => number(['stock' => '-1'], 'stock')));

test('Cantidad cero rechazada', fn () => rejects(fn () => number(['cantidad' => '0'], 'cantidad', 1)));

test('Cantidad decimal rechazada', fn () => rejects(fn () => number(['cantidad' => '2.5'], 'cantidad', 1)));

test('Desbordamiento entero rechazado', fn () => rejects(fn () => number(['stock' => '2147483648'], 'stock')));

test('Precio decimal válido', fn () => price(['precio' => '999.50']) === '999.50');

test('Precio negativo rechazado', fn () => rejects(fn () => price(['precio' => '-2'])));

test('Precio con tres decimales rechazado', fn () => rejects(fn () => price(['precio' => '2.123'])));

test('Precio fuera del rango rechazado', fn () => rejects(fn () => price(['precio' => '10000000000'])));

test('Nombre vacío rechazado', fn () => rejects(fn () => field(['nombre' => '   '], 'nombre', 100)));

test('Caracteres UTF-8 aceptados', fn () => field(['nombre' => '  Audífonos  '], 'nombre', 9) === 'Audífonos');

test('Texto excesivo rechazado', fn () => rejects(fn () => field(['nombre' => 'abcd'], 'nombre', 3)));

test('Stock bajo 4 < 5', fn () => lowStock(['estado' => 1, 'stock_actual' => 4, 'stock_minimo' => 5]));

test('Stock igual al mínimo no alerta', fn () => !lowStock(['estado' => 1, 'stock_actual' => 5, 'stock_minimo' => 5]));

test('Inactivo no alerta', fn () => !lowStock(['estado' => 0, 'stock_actual' => 0, 'stock_minimo' => 5]));

test('Escape de HTML', fn () => h('<script>') === '&lt;script&gt;');

$sql = file_get_contents(__DIR__ . '/../sql/tecnostock.sql');

test('Hash de acceso inicial verificable', function () use ($sql) {
    preg_match('/(\$2y\$[^\x27]+)/', $sql, $m);
    return isset($m[1]) && password_verify('TecnoDemo2026!', $m[1]);
});

echo "Total: $pass aprobadas, $fail fallidas\n";
exit($fail ? 1 : 0);
