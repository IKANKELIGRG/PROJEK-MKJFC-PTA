<?php
require __DIR__ . '/env.php';

// No-op for variables the platform already set; fills in local values.
loadEnvFile(__DIR__ . '/.env');

// Alamat asas sistem. Tukar bila dipindahkan ke pelayan sebenar.
define('BASE_URL', env('BASE_URL', 'http://localhost/mkjfc'));

// Berapa minit pautan reset kata laluan sah
define('RESET_MINIT', env('RESET_MINIT', 30));
