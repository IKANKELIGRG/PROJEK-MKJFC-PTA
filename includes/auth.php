<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajib_login($peranan) {
    // Elak browser simpan salinan halaman (supaya butang Back tak papar halaman lepas logout)
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header("Pragma: no-cache");

    if (!isset($_SESSION['peranan'])) {
        header("Location: ../index.php");
        exit;
    }

    if ($_SESSION['peranan'] !== $peranan) {
        if ($_SESSION['peranan'] === 'pengurusan') {
            header("Location: ../pengurusan/dashboard_management.php");
        } else {
            header("Location: ../jurulatih/dashboard_coach.php");
        }
        exit;
    }
}