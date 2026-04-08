<?php
if (!defined('APP_BOOTSTRAPPED')) {
    define('APP_BOOTSTRAPPED', true);

    function app_load_env($path) {
        if (!is_file($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            $value = trim($value, "\"'");
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }

    function app_env($key, $default = null) {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }

    app_load_env(__DIR__ . '/.env');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    function db_connect() {
        $host = app_env('DB_HOST', 'localhost');
        $name = app_env('DB_NAME', 'login_db');
        $user = app_env('DB_USER', 'root');
        $pass = app_env('DB_PASS', '');
        $conn = new mysqli($host, $user, $pass, $name);
        if ($conn->connect_error) {
            http_response_code(500);
            exit('Erro interno de conexão.');
        }
        $conn->set_charset('utf8mb4');
        return $conn;
    }

    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function csrf_input() {
        $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $token . '">';
    }

    function csrf_verify_or_die() {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            http_response_code(403);
            exit('CSRF inválido.');
        }
    }

    function require_auth() {
        if (empty($_SESSION['user_id']) || empty($_SESSION['usuario']) || empty($_SESSION['role'])) {
            header('Location: login.html');
            exit;
        }
    }

    function session_regenerate_on_login() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
