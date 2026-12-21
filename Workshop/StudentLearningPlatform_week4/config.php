<?php
if (PHP_SAPI === 'cli-server') {
    // Local computer through SSH tunnel
    $host = '127.0.0.1;port=3307';
} else {
    // Herald College server
    $host = 'localhost';
}
$db = 'np03cs4a240206';
$user = 'np03cs4a240206';
$pass = 'ahx6YZksvskUU4';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
