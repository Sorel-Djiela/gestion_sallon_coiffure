<?php
declare(strict_types=1);

/* Configuration : adapter ces valeurs a votre installation locale. */
date_default_timezone_set('Africa/Douala');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('BEAUTERDVSESSID');
    $httpsActif = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $httpsActif,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

$hote = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$base = getenv('DB_NAME') ?: 'beauterdv';
$utilisateur = getenv('DB_USER') ?: 'root';
$motDePasse = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

$dsn = "mysql:host={$hote};port={$port};dbname={$base};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $utilisateur, $motDePasse, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false
    ]);
    $pdo->exec("SET time_zone = '+01:00'");
} catch (PDOException $exception) {
    error_log('BeautéRDV - erreur de connexion : ' . $exception->getMessage());
    http_response_code(500);
    exit('Service temporairement indisponible. Vérifiez la configuration de la base de données.');
}
