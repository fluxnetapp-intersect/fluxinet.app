<?php
/**
 * Database Connection Configuration (PDO)
 * Fluxinet Platform
 */

$host    = 'localhost';
$db      = 'fluxinet_db';
$user    = 'root';
$pass    = ''; // Update with your MySQL password
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Fail gracefully on connection failure
    error_log("Database Connection Error: " . $e->getMessage());
    die("Database connection error. Please ensure the database server is running and configuration is correct.");
}