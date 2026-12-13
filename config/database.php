<?php
declare(strict_types=1);

$dbHost    = 'localhost';
$dbName    = 'db_pmb_unbor';$dbUser    = 'root';
$dbPass    = '';$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn,$dbUser, $dbPass,$pdoOptions);
} catch (PDOException $e) {
    error_log('[PMB-UNBOR DB Error] ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Silakan periksa konfigurasi server.');
}