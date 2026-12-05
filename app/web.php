<?php
// Evita que un texto ingresado por el usuario se interprete como HTML.
function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect($pagina) {
    header('Location: index.php?page=' . $pagina);
    exit;
}

// Token para comprobar que el formulario pertenece a la sesión actual.
function csrf() {
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function token() {
    echo '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function checkCsrf() {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrf(), $token)) {
        throw new DomainException('Sesión del formulario vencida. Intenta nuevamente.');
    }
}

function flash($mensaje, $tipo = 'success') {
    $_SESSION['flash'] = [$mensaje, $tipo];
}

function messages() {
    if (isset($_SESSION['flash'])) {
        $mensaje = $_SESSION['flash'][0];
        $tipo = $_SESSION['flash'][1];
        unset($_SESSION['flash']);
        echo '<div role="status" class="alert alert-' . h($tipo) . '">' . h($mensaje) . '</div>';
    }
}

function formValue($datos, $campo, $predeterminado = '') {
    return h($datos[$campo] ?? $predeterminado);
}
