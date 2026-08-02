<?php

header('Content-Type: text/html; charset=utf-8');
setlocale(LC_ALL, 'ru_RU.utf8');

$iniFields = parse_ini_file(__DIR__ . '/config.ini', true);
if ($iniFields === false || !isset($iniFields['database'])) {
    throw new RuntimeException('Не удалось прочитать настройки базы данных.');
}

define('DB_HOST', $iniFields['database']['host']);
define('DB_NAME', $iniFields['database']['base']);
define('DB_USER', $iniFields['database']['user']);
define('DB_PASW', $iniFields['database']['pass']);

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}

require_once __DIR__ . '/classes/prak100.php';
$db = new prak100(DB_USER, DB_PASW, DB_HOST, DB_NAME);
