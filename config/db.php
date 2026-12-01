<?php


require __DIR__ . '/env.php';

// No-op for variables the platform already set; fills in local values.
loadEnvFile(__DIR__ . '/.env');

$conn = new mysqli(
    env('DB_HOST', 'localhost'),
    env('DB_USERNAME', 'root'),
    env('DB_PASSWORD', ''),
    env('DB_DATABASE', 'mkjfc_db')
);

if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
