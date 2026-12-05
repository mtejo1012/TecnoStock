<?php
// Ajustar según XAMPP. Las variables de entorno permiten usar una BD de pruebas.
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = getenv('TS_DB_HOST') ?: '127.0.0.1';
        $port = getenv('TS_DB_PORT') ?: '3306';
        $name = getenv('TS_DB_NAME') ?: 'tecnostock';
        $user = getenv('TS_DB_USER') ?: 'root';
        $pass = getenv('TS_DB_PASS') ?: '';
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
    return $pdo;
}
