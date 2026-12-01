<?php
// Fluxinet waitlist — database connection
// Fill in your real credentials, or (better) set them as environment
// variables on your server and leave the getenv() fallbacks in place.

declare(strict_types=1);

$dbHost = getenv('FLUXINET_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('FLUXINET_DB_NAME') ?: 'fluxinet';
$dbUser = getenv('FLUXINET_DB_USER') ?: 'root';
$dbPass = getenv('FLUXINET_DB_PASS') ?: '';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    // Don't leak connection details to visitors.
    http_response_code(500);
    error_log('Fluxinet DB connection failed: ' . $e->getMessage());
    die('Something went wrong on our end. Please try again shortly.');
}