<section class="login-panel panel mx-auto">
    <p class="eyebrow">ACCESO PRIVADO</p>
    <h1>Iniciar sesión</h1>
    <p class="text-secondary">Ingresa tus credenciales para administrar el inventario.</p>
    <form method="post" class="validate" novalidate>
        <?php token(); ?>
        <input type="hidden" name="action" value="login">
        <label for="correo" class="form-label">Correo electrónico</label>
        <input id="correo" name="correo" type="email" class="form-control mb-3" required maxlength="150" autocomplete="username">
        <label for="clave" class="form-label">Contraseña</label>
        <input id="clave" name="clave" type="password" class="form-control mb-3" required autocomplete="current-password">
        <button class="btn btn-primary w-100">Ingresar</button>
    </form>
</section>
