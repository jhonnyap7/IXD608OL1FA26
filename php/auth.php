<?php

function sopheaStartSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent()) {
        throw new RuntimeException('Cannot start session after output.');
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('SOPHEA_ADMIN');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/IXD608OL1FA26/amaya.jonathan/admin/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

function sopheaAdminAuthenticated(): bool
{
    sopheaStartSession();

    return ($_SESSION['sophea_admin'] ?? false) === true;
}

function sopheaRequireAdmin(): void
{
    if (!sopheaAdminAuthenticated()) {
        header('Location: login.php');
        exit;
    }
}

function sopheaLogin(string $password): bool
{
    sopheaStartSession();

    $configPath = dirname(__DIR__, 3) . '/sophea_private/admin_config.php';

    if (!is_file($configPath)) {
        throw new RuntimeException('Administrator configuration not found.');
    }

    $config = require $configPath;

    $hash = $config['password_hash'] ?? '';

    if (!is_string($hash) || $hash === '') {
        return false;
    }

    if (!password_verify($password, $hash)) {
        return false;
    }

    session_regenerate_id(true);

    $_SESSION['sophea_admin'] = true;

    return true;
}

function sopheaLogout(): void
{
    sopheaStartSession();

    $_SESSION = [];

    session_destroy();
}

function sopheaCsrfToken(): string
{
    sopheaStartSession();

    if (empty($_SESSION['sophea_csrf'])) {
        $_SESSION['sophea_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['sophea_csrf'];
}

function sopheaVerifyCsrf(?string $token): bool
{
    sopheaStartSession();

    return is_string($token)
        && isset($_SESSION['sophea_csrf'])
        && hash_equals($_SESSION['sophea_csrf'], $token);
}