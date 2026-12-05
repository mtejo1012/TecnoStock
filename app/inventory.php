<?php
require_once __DIR__ . '/db.php';

// Ejecuta una consulta preparada para separar el SQL de los datos del usuario.
function query($db, $sql, $params = []) {
    $consulta = $db->prepare($sql);
    $consulta->execute($params);
    return $consulta;
}

function field($datos, $campo, $maximo, $obligatorio = true) {
    $texto = $datos[$campo] ?? '';
    if (!is_string($texto)) {
        throw new DomainException('Dato inválido: ' . $campo);
    }
    $texto = trim($texto);
    // Se cuentan caracteres, incluyendo letras con tilde.
    if (preg_match('//u', $texto) !== 1 || preg_match_all('/./us', $texto) > $maximo || ($obligatorio && $texto === '')) {
        throw new DomainException('Revisa el campo ' . $campo . ' (máximo ' . $maximo . ' caracteres).');
    }
    return $texto;
}

function number($datos, $campo, $minimo = 0) {
    $numero = filter_var($datos[$campo] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $minimo, 'max_range' => 2147483647]
    ]);
    if ($numero === false) {
        throw new DomainException('El campo ' . $campo . ' debe ser un entero entre ' . $minimo . ' y 2147483647.');
    }
    return $numero;
}

function price($datos) {
    $precio = $datos['precio'] ?? '';
    // Precio no negativo, con hasta 10 dígitos enteros y 2 decimales.
    if (!is_string($precio) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $precio)) {
        throw new DomainException('Precio inválido: usa un número no negativo con hasta dos decimales.');
    }
    return $precio;
}

function authenticate($db, $correo, $clave) {
    $sql = 'SELECT * FROM usuario WHERE correo = ? AND estado = 1';
    $usuario = query($db, $sql, [$correo])->fetch();
    if (!$usuario || !password_verify($clave, $usuario['clave'])) {
        return null;
    }
    unset($usuario['clave']);
    return $usuario;
}

// Bloquea el registro mientras dura una transacción de inventario.
function lockProduct($db, $idProducto) {
    $sql = 'SELECT * FROM producto WHERE id_producto = ? FOR UPDATE';
    $producto = query($db, $sql, [$idProducto])->fetch();
    if (!$producto || !$producto['estado']) {
        throw new DomainException('El producto no existe o está desactivado.');
    }
    return $producto;
}

// Registra el movimiento y actualiza el stock dentro de la misma transacción.
function applyMovement($db, $producto, $tipo, $cantidad, $observacion, $idUsuario) {
    if ($tipo !== 'entrada' && $tipo !== 'salida') {
        throw new DomainException('Tipo de movimiento inválido.');
    }
    if ($cantidad < 1 || $cantidad > 2147483647) {
        throw new DomainException('Cantidad de movimiento inválida.');
    }

    $stockActual = (int) $producto['stock_actual'];
    if ($tipo === 'entrada') {
        $nuevoStock = $stockActual + $cantidad;
    } else {
        $nuevoStock = $stockActual - $cantidad;
    }

    if ($nuevoStock < 0) {
        throw new DomainException('Stock insuficiente. Disponible: ' . $stockActual . '.');
    }
    if ($nuevoStock > 2147483647) {
        throw new DomainException('La cantidad supera el máximo de stock.');
    }

    $sql = 'INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario) VALUES (?, ?, ?, ?, ?)';
    query($db, $sql, [$tipo, $cantidad, $observacion, $producto['id_producto'], $idUsuario]);

    $sql = 'UPDATE producto SET stock_actual = ? WHERE id_producto = ?';
    query($db, $sql, [$nuevoStock, $producto['id_producto']]);
}

function registerMovement($db, $datos, $idUsuario) {
    $idProducto = number($datos, 'id_producto', 1);
    $tipo = field($datos, 'tipo', 10);
    $cantidad = number($datos, 'cantidad', 1);
    $observacion = field($datos, 'observacion', 255, false);

    $db->beginTransaction();
    try {
        $producto = lockProduct($db, $idProducto);
        applyMovement($db, $producto, $tipo, $cantidad, $observacion, $idUsuario);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

// Si el ID es cero, crea un producto. Si ya existe, lo modifica.
function saveProduct($db, $datos, $idUsuario) {
    $id = number($datos, 'id_producto');
    $idCategoria = number($datos, 'id_categoria', 1);
    $codigo = strtoupper(field($datos, 'codigo', 40));
    $nombre = field($datos, 'nombre', 100);
    $descripcion = field($datos, 'descripcion', 500, false);
    $precio = price($datos);
    $stock = number($datos, 'stock_actual');
    $minimo = number($datos, 'stock_minimo');
    $esNuevo = $id === 0;
    $stockOriginal = 0;
    if (!$esNuevo) {
        $stockOriginal = number($datos, 'stock_original');
    }

    $db->beginTransaction();
    try {
        $categoria = query($db, 'SELECT estado FROM categoria WHERE id_categoria = ? FOR UPDATE', [$idCategoria])->fetch();
        if (!$categoria || !$categoria['estado']) {
            throw new DomainException('Selecciona una categoría activa.');
        }

        if ($esNuevo) {
            $sql = 'INSERT INTO producto (codigo, nombre, descripcion, precio, stock_minimo, id_categoria) VALUES (?, ?, ?, ?, ?, ?)';
            query($db, $sql, [$codigo, $nombre, $descripcion, $precio, $minimo, $idCategoria]);
            $id = (int) $db->lastInsertId();
        } else {
            $producto = lockProduct($db, $id);
            // Evita sobrescribir movimientos hechos mientras se editaba el formulario.
            if ($stock === $stockOriginal) {
                $stock = (int) $producto['stock_actual'];
            } elseif ($stockOriginal !== (int) $producto['stock_actual']) {
                throw new DomainException('El stock cambió mientras editabas. Recarga y vuelve a intentar.');
            }
            $sql = 'UPDATE producto SET codigo = ?, nombre = ?, descripcion = ?, precio = ?, stock_minimo = ?, id_categoria = ? WHERE id_producto = ?';
            query($db, $sql, [$codigo, $nombre, $descripcion, $precio, $minimo, $idCategoria, $id]);
        }

        // El stock inicial y los ajustes también quedan en el historial.
        $producto = lockProduct($db, $id);
        $diferencia = $stock - (int) $producto['stock_actual'];
        if ($diferencia !== 0) {
            $tipo = 'entrada';
            if ($diferencia < 0) {
                $tipo = 'salida';
            }
            $observacion = 'Ajuste desde edición de producto';
            if ($esNuevo) {
                $observacion = 'Stock inicial';
            }
            applyMovement($db, $producto, $tipo, abs($diferencia), $observacion, $idUsuario);
        }

        $db->commit();
        return $id;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

// No se usa DELETE, porque se debe conservar el historial del producto.
function deactivateProduct($db, $id) {
    $db->beginTransaction();
    try {
        lockProduct($db, $id);
        query($db, 'UPDATE producto SET estado = 0 WHERE id_producto = ?', [$id]);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function saveCategory($db, $datos) {
    $id = number($datos, 'id_categoria');
    $nombre = field($datos, 'nombre', 80);
    $descripcion = field($datos, 'descripcion', 255, false);
    if ($id === 0) {
        query($db, 'INSERT INTO categoria (nombre, descripcion) VALUES (?, ?)', [$nombre, $descripcion]);
    } else {
        $categoria = query($db, 'SELECT id_categoria FROM categoria WHERE id_categoria = ?', [$id])->fetch();
        if (!$categoria) {
            throw new DomainException('Categoría inexistente.');
        }
        query($db, 'UPDATE categoria SET nombre = ?, descripcion = ? WHERE id_categoria = ?', [$nombre, $descripcion, $id]);
    }
}

function toggleCategory($db, $id) {
    $db->beginTransaction();
    try {
        $categoria = query($db, 'SELECT estado FROM categoria WHERE id_categoria = ? FOR UPDATE', [$id])->fetch();
        if (!$categoria) {
            throw new DomainException('Categoría inexistente.');
        }
        $estado = 1;
        if ($categoria['estado']) {
            $activo = query($db, 'SELECT id_producto FROM producto WHERE id_categoria = ? AND estado = 1 LIMIT 1 FOR UPDATE', [$id])->fetch();
            if ($activo) {
                throw new DomainException('La categoría contiene productos activos. Reasígnalos o desactívalos primero.');
            }
            $estado = 0;
        }
        query($db, 'UPDATE categoria SET estado = ? WHERE id_categoria = ?', [$estado, $id]);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function products($db, $busqueda = '', $estado = 'active') {
    $sql = 'SELECT p.*, c.nombre AS categoria FROM producto p JOIN categoria c ON c.id_categoria = p.id_categoria WHERE 1 = 1';
    $parametros = [];
    if ($estado === 'active') {
        $sql .= ' AND p.estado = 1';
    }
    if ($estado === 'inactive') {
        $sql .= ' AND p.estado = 0';
    }
    if ($busqueda !== '') {
        $sql .= ' AND (p.nombre LIKE ? OR p.codigo LIKE ? OR c.nombre LIKE ?)';
        $texto = '%' . $busqueda . '%';
        $parametros = [$texto, $texto, $texto];
    }
    $sql .= ' ORDER BY p.nombre, p.id_producto';
    return query($db, $sql, $parametros)->fetchAll();
}

function lowStock($producto) {
    return (int) $producto['estado'] === 1 && (int) $producto['stock_actual'] < (int) $producto['stock_minimo'];
}
