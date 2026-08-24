<?php

declare(strict_types=1);

const APP_NAME = 'Synergy Food';

/*
 * Database configuration.
 * Every value can be overridden with an environment variable — this is how the
 * app gets configured on Render (Dashboard > Environment, or render.yaml envVars).
 * With no env vars set, the defaults match your local XAMPP phpMyAdmin setup.
 */
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');   // "mysql" (default) or "sqlite"
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'dbmspsa');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_SSL', getenv('DB_SSL') === '1');            // TLS for cloud MySQL (TiDB/Aiven)
define('DB_SQLITE_PATH', getenv('DB_SQLITE_PATH')
    ?: (__DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'synergy.sqlite'));

session_start();

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function asset(string $filename): string
{
    return file_exists(__DIR__ . '/assets/' . $filename) ? 'assets/' . $filename : $filename;
}

function redirect(string $url = 'index.php'): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid request token. Please go back and try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function pull_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}
