<?php
require_once __DIR__.'/app/inventory.php';
require_once __DIR__.'/app/web.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'products';
$allowed=['products','product','movement','history','categories','category','login'];
if (!in_array($page, $allowed, true)) {
    $page = 'products';
}
$uid = (int)($_SESSION['uid'] ?? 0);
$user = null;
$db = null;
$error = null;
$old = [];
try {
    $db=db();
    if ($uid) {
        $user=query($db,'SELECT id_usuario,nombre FROM usuario WHERE id_usuario=? AND estado=1',[$uid])->fetch();
        if (!$user) {
            unset($_SESSION['uid']);
            $uid = 0;
        }
    }
    if (!$uid) {
        $page = 'login';
    } elseif ($page === 'login') {
        $page = 'products';
    }
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $action = $_POST['action'] ?? '';
        checkCsrf();
        if ($action==='login' && !$uid) {
            $email = field($_POST, 'correo', 150);
            $pass = $_POST['clave'] ?? '';
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !is_string($pass) || strlen($pass)>4096) throw new DomainException('Credenciales incorrectas.');
            $u=authenticate($db,$email,$pass);
            if (!$u) throw new DomainException('Correo o contraseña incorrectos.');
            session_regenerate_id(true);
            $_SESSION['uid'] = $u['id_usuario'];
            unset($_SESSION['csrf']);
            flash('Sesión iniciada correctamente.');
            redirect('products');
        }
        if (!$uid) throw new DomainException('Debes iniciar sesión.');
        switch($action) {
            case 'logout':
                $_SESSION=[];
                session_destroy();
                redirect('login');
                break;
            case 'save_product':
                $page='product';
                $old=$_POST;
                saveProduct($db,$_POST,$uid);
                flash('Producto guardado.');
                redirect('products');
                break;
            case 'deactivate':
                $page='products';
                deactivateProduct($db,number($_POST,'id_producto',1));
                flash('Producto desactivado. Su historial se conserva.');
                redirect('products');
                break;
            case 'movement':
                $page='movement';
                $old=$_POST;
                registerMovement($db,$_POST,$uid);
                flash('Movimiento registrado y stock actualizado.');
                redirect('history');
                break;
            case 'save_category':
                $page='category';
                $old=$_POST;
                saveCategory($db,$_POST);
                flash('Categoría guardada.');
                redirect('categories');
                break;
            case 'toggle_category':
                $page='categories';
                toggleCategory($db,number($_POST,'id_categoria',1));
                flash('Estado de categoría actualizado.');
                redirect('categories');
                break;
            default: throw new DomainException('Operación no válida.');
        }
    }
} catch (DomainException $e) {
    $error = $e->getMessage();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error=($e->errorInfo[1] ?? 0)==1062 ? 'El código o nombre único ya existe. Utiliza otro.' : 'No fue posible completar la operación. Revisa la conexión o intenta nuevamente.';
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Ocurrió un error inesperado. Intenta nuevamente.';
}
// Preparar los datos antes de renderizar; no mostrar errores técnicos ni trazas al usuario.
$rows = [];
$cats = [];
$p = [];
$active = [];
$totals = ['n'=>0,'low'=>0,'units'=>0];
$search=is_string($_GET['q'] ?? null)?trim($_GET['q']):'';
$status=is_string($_GET['status'] ?? null)&&in_array($_GET['status'],['active','inactive','all'],true)?$_GET['status']:'active';
try {
    if ($uid && $db && $user) {
        if ($page==='products') {
            $rows=products($db,$search,$status);
            $totals=query($db,'SELECT COUNT(*) n, COALESCE(SUM(stock_actual < stock_minimo),0) low, COALESCE(SUM(stock_actual),0) units FROM producto WHERE estado=1')->fetch();
        }
        if ($page==='product' || $page==='category') {
            $key=$page==='product'?'id_producto':'id_categoria';
            $id=isset($old[$key])?number($old,$key):(filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0);
            $table=$page==='product'?'producto':'categoria';
            if ($id) {
                $p=query($db,"SELECT * FROM $table WHERE $key=?",[$id])->fetch(); // nombres internos fijos
                if (!$p || ($page === 'product' && !$p['estado'])) {
                    $error = 'Registro inexistente o no editable.';
                    $p = [];
                    if ($page === 'product') {
                        $page = 'products';
                        $rows = products($db);
                    } else {
                        $page = 'categories';
                        $rows = query($db, 'SELECT * FROM categoria ORDER BY nombre')->fetchAll();
                    }
                }
            }
            if ($page === 'product') {
                $p['stock_original'] = $p['stock_actual'] ?? 0;
                $cats = query($db, 'SELECT * FROM categoria WHERE estado = 1 ORDER BY nombre')->fetchAll();
            }
            // Conservar datos ingresados, excepto arrays manipulados.
            foreach ($old as $k => $v) {
                if (is_string($v)) {
                    $p[$k] = $v;
                }
            }
        }
        if ($page==='movement') $active=products($db);
        if ($page==='history') $rows=query($db,'SELECT m.*,p.codigo,p.nombre AS producto,u.nombre AS usuario FROM movimiento m JOIN producto p ON p.id_producto=m.id_producto JOIN usuario u ON u.id_usuario=m.id_usuario ORDER BY m.fecha_hora DESC,m.id_movimiento DESC')->fetchAll();
        if ($page==='categories') $rows=query($db,'SELECT * FROM categoria ORDER BY nombre')->fetchAll();
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'No fue posible cargar los datos. Comprueba la conexión o los datos ingresados.';
}
$titles=['products'=>'Inventario','product'=>!empty($p['id_producto'])?'Editar producto':'Nuevo producto','movement'=>'Registrar movimiento','history'=>'Historial de movimientos','categories'=>'Categorías','category'=>!empty($p['id_categoria'])?'Editar categoría':'Nueva categoría','login'=>'Iniciar sesión'];
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?=h($titles[$page])?> | TecnoStock</title>
            <link rel="stylesheet" href="assets/bootstrap.min.css">
            <link rel="stylesheet" href="assets/style.css">
            <script defer src="assets/app.js"></script>
        </head>
        <body>
            <header class="topbar">
                <div class="container shell d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <a class="brand" href="index.php">
                        <span class="brand-mark">TS</span>
                        <span>TecnoStock <small>GESTIÓN DE INVENTARIO</small>
                        </span>
                    </a>
                    <?php if($uid && $user): ?>
                        <div class="d-flex align-items-center gap-3">
                            <span class="user-name"><?=h($user['nombre'])?></span>
                            <form method="post">
                                <?php token(); ?>
                                <input type="hidden" name="action" value="logout">
                                <button class="btn btn-outline-light btn-sm">Cerrar sesión</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </header>
            <?php if($uid && $user): ?>
                <nav class="navstrip" aria-label="Navegación principal">
                    <div class="container shell d-flex flex-wrap gap-1">
                        <?php foreach(['products'=>'Productos','categories'=>'Categorías','movement'=>'Entrada / salida','history'=>'Historial'] as $key=>$label): ?>
                            <a class="navlink <?=($page===$key || ($key==='products'&&$page==='product') || ($key==='categories'&&$page==='category'))?'selected':''?>" href="?page=<?=$key?>"><?=h($label)?></a>
                        <?php endforeach; ?>
                    </div>
                </nav>
            <?php endif; ?>
            <main class="container shell py-4">
                <?php messages(); ?>
                <?php if ($error): ?>
                <div role="alert" class="alert alert-danger">
                    <?=h($error)?>
                </div>
            <?php endif; ?>
            <?php if (!$uid || !$user): ?>
                <?php require __DIR__ . '/views/login.php'; ?>
            <?php else: ?>
                <?php require __DIR__ . '/views/' . $page . '.php'; ?>
            <?php endif; ?>
        </main>
        <footer class="container shell footer">TecnoStock · Sistema local de inventario</footer>
    </body>
</html>
