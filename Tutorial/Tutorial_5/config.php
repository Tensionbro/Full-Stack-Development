<?php 
if (PHP_SAPI === 'cli-server') {
 // php -S on your computer: through the tunnel

$host = '127.0.0.1;port=3307';

} else {

// on the server

$host = 'localhost';

}


$db = 'np03cs4a250209'; // your username 
$user = 'np03cs4a250209'; 
$pass = 'oc2EzMqCzrSonC'; // from your login email
$charset = 'utf8mb4';


$dsn = "mysql:host=$host;dbname=$db;charset=$charset";