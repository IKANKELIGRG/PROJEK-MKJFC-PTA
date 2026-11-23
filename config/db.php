<?php
$conn = new mysqli("localhost", "root", "", "mkjfc_db");

if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
