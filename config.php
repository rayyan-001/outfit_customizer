<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'outfit_customizer');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'OutfitCraft');
define('APP_URL', 'http://localhost/projects/outfit-customizer');
define('APP_VERSION', '1.0.0');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_LOGOS', __DIR__ . '/uploads/logos/');
define('UPLOAD_PRODUCTS', __DIR__ . '/uploads/products/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

define('ALLOWED_TYPES', ['image/jpeg','image/png','image/gif','image/webp']);
define('ALLOWED_EXTS', ['jpg','jpeg','png','gif','webp']);

define('SESSION_LIFETIME', 7200);

define('FREE_SHIPPING_THRESHOLD', 100.00);
define('SHIPPING_COST', 8.99);

date_default_timezone_set('Asia/Kolkata');

ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}