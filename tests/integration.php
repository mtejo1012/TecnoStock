<?php
// Pruebas reales contra una base exclusiva. No ejecutar contra la base de trabajo.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/inventory.php';

if (getenv('TS_DB_NAME') !== 'tecnostock_pruebas') {
    fwrite(STDERR, "Configura TS_DB_NAME=tecnostock_pruebas. Ver README.\n");
    exit(1);
}

try {
    $db = db();
} catch (Throwable $e) {
    fwrite(STDERR, "Conexión de pruebas fallida: {$e->getMessage()}\n");
    exit(1);
}

$pass = 0;
$fail = 0;

function t(string $name, callable $fn): void {
    global $pass, $fail;
    try {
        if (!$fn ()) throw new RuntimeException('Resultado no coincide');
        echo "OK | $name\n";
        $pass++;
    } catch (Throwable $e) {
        echo "FALLO | $name | {$e->getMessage()}\n";
        $fail++;
    }

}

function bad(callable $fn, string $class = DomainException::class): bool {
    try {
        $fn ();
        return false;
    } catch (Throwable $e) {
        if (!($e instanceof $class)) throw $e;
        return true;
    }

}

function product(PDO $db, int $id): array {
    return query($db, 'SELECT * FROM producto WHERE id_producto=?', [$id])->fetch() ?: [];
}

function countMoves(PDO $db, int $id): int {
    return (int) query($db, 'SELECT COUNT(*) FROM movimiento WHERE id_producto=?', [$id])->fetchColumn();
}

$u = authenticate($db, 'admin@tecnostock.local', 'TecnoDemo2026!');

if (!$u) {
    fwrite(STDERR, "Faltan datos iniciales.\n");
    exit(1);
}

$uid = (int) $u['id_usuario'];

$code = 'TEST-' . bin2hex(random_bytes(5));
$id = 0;
$cat = 0;
$cat2 = 0;

$d = [
    'id_producto' => '0',
    'codigo' => $code,
    'nombre' => 'Teclado ' . $code,
    'descripcion' => 'Prueba',
    'precio' => '10000.50',
    'stock_actual' => '10',
    'stock_minimo' => '5',
    'id_categoria' => '1'
];

t('T01 acceso válido', fn () => authenticate($db, 'admin@tecnostock.local', 'TecnoDemo2026!') !== null);

t('T02 acceso inválido', fn () => authenticate($db, 'admin@tecnostock.local', 'incorrecta') === null);

t('T03 alta de producto y movimiento inicial', function () use ($db, $uid, $d, &$id) {
    $id = saveProduct($db, $d, $uid);
    return (int) product($db, $id)['stock_actual'] === 10 && countMoves($db, $id) === 1;
});

if (!$id) {
    echo "No es posible continuar sin producto.\n";
    exit(1);
}

t('T04 código duplicado', fn () => bad(fn () => saveProduct($db, $d, $uid), PDOException::class));

t('T05 búsqueda por código', fn () => in_array($id, array_map('intval', array_column(products($db, $code), 'id_producto')), true));

t('T06 búsqueda por nombre', fn () => in_array($id, array_map('intval', array_column(products($db, 'Teclado ' . $code), 'id_producto')), true));

t('T07 búsqueda por categoría', fn () => in_array($id, array_map('intval', array_column(products($db, 'Cables y adaptadores'), 'id_producto')), true));

t('T08 entrada +4: stock 14', function () use ($db, $id, $uid) {
    registerMovement($db, ['id_producto' => $id, 'tipo' => 'entrada', 'cantidad' => '4'], $uid);
    return (int) product($db, $id)['stock_actual'] === 14;
});

t('T09 salida -9: stock 5, sin alerta', function () use ($db, $id, $uid) {
    registerMovement($db, ['id_producto' => $id, 'tipo' => 'salida', 'cantidad' => '9'], $uid);
    $p = product($db, $id);
    return (int) $p['stock_actual'] === 5 && !lowStock($p);
});

t('T10 salida -1: stock 4, con alerta', function () use ($db, $id, $uid) {
    registerMovement($db, ['id_producto' => $id, 'tipo' => 'salida', 'cantidad' => '1'], $uid);
    return (int) product($db, $id)['stock_actual'] === 4 && lowStock(product($db, $id));
});

t('T11 salida excesiva: sin cambios', function () use ($db, $id, $uid) {
    $before = countMoves($db, $id);
    return bad(fn () => registerMovement($db, ['id_producto' => $id, 'tipo' => 'salida', 'cantidad' => '5'], $uid))
        && (int) product($db, $id)['stock_actual'] === 4 && countMoves($db, $id) === $before;
});

t('T12 cantidad cero y negativa', fn () => bad(fn () => registerMovement($db, ['id_producto' => $id, 'tipo' => 'entrada', 'cantidad' => '0'], $uid))
    && bad(fn () => registerMovement($db, ['id_producto' => $id, 'tipo' => 'entrada', 'cantidad' => '-1'], $uid)));

t('T13 salida exacta: stock 0', function () use ($db, $id, $uid) {
    registerMovement($db, ['id_producto' => $id, 'tipo' => 'salida', 'cantidad' => '4'], $uid);
    return (int) product($db, $id)['stock_actual'] === 0;
});

t('T14 edición de datos y ajuste +6', function () use ($db, $uid, $id, $d) {
    $e = array_replace($d, [
        'id_producto' => $id,
        'stock_original' => '0',
        'stock_actual' => '6',
        'stock_minimo' => '7',
        'id_categoria' => '2',
        'precio' => '1234.50',
        'descripcion' => 'Editado'
    ]);
    $before = countMoves($db, $id);
    saveProduct($db, $e, $uid);
    $p = product($db, $id);
    return (int) $p['stock_actual'] === 6 && (int) $p['stock_minimo'] === 7 && (int) $p['id_categoria'] === 2
        && $p['precio'] === '1234.50' && $p['descripcion'] === 'Editado' && countMoves($db, $id) === $before + 1;
});

t('T15 FK inválida provoca rollback', function () use ($db, $id) {
    $before = countMoves($db, $id);
    return bad(fn () => registerMovement($db, ['id_producto' => $id, 'tipo' => 'entrada', 'cantidad' => '1'], 2147483647), PDOException::class)
        && (int) product($db, $id)['stock_actual'] === 6 && countMoves($db, $id) === $before;
});

t('T16 desactivación conserva historial', function () use ($db, $id) {
    $before = countMoves($db, $id);
    deactivateProduct($db, $id);
    return (int) product($db, $id)['estado'] === 0 && countMoves($db, $id) === $before
        && !in_array($id, array_map('intval', array_column(products($db), 'id_producto')), true);
});

t('T17 movimiento sobre inactivo rechazado', fn () => bad(fn () => registerMovement($db, ['id_producto' => $id, 'tipo' => 'entrada', 'cantidad' => '1'], $uid)));

t('T18 categorías: alta, edición y desactivación', function () use ($db, $code) {
    saveCategory($db, ['id_categoria' => '0', 'nombre' => $code, 'descripcion' => 'Prueba']);
    $c = (int) $db->lastInsertId();
    saveCategory($db, ['id_categoria' => $c, 'nombre' => $code, 'descripcion' => 'Editada']);
    toggleCategory($db, $c);
    $r = query($db, 'SELECT * FROM categoria WHERE id_categoria=?', [$c])->fetch();
    return!$r['estado'] && $r['descripcion'] === 'Editada';
});

t('T19 categoría con activos no se desactiva', fn () => bad(fn () => toggleCategory($db, 1)));

t('T20 integridad: suma de movimientos = stock', function () use ($db, $id) {
    $sum = query($db, "SELECT SUM(CASE WHEN tipo='entrada' THEN cantidad ELSE -cantidad END) FROM movimiento WHERE id_producto=?", [$id])->fetchColumn();
    return (int) $sum === (int) product($db, $id)['stock_actual'];
});

t('T21 restricción SQL de stock negativo', fn () => bad(fn () => query($db, 'UPDATE producto SET stock_actual=-1 WHERE id_producto=?', [$id]), PDOException::class));

t('T22 FK impide eliminar producto con movimientos', fn () => bad(fn () => query($db, 'DELETE FROM producto WHERE id_producto=?', [$id]), PDOException::class));

echo "Total: $pass aprobadas, $fail fallidas\n";
exit($fail ? 1 : 0);
