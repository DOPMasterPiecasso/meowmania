<?php
// router.php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Jika file ada, layani file tersebut (CSS, JS, Gambar)
if (file_exists(__DIR__ . $uri) && is_file(__DIR__ . $uri)) {
    return false; 
}

// Jika tidak, serve index.php
require __DIR__ . '/index.php';
?>