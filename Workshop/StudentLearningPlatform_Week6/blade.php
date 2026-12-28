<?php
require_once __DIR__ . '/vendor/autoload.php';
use eftec\bladeone\BladeOne;
// Location of Blade templates
$views = __DIR__ . '/views';
// Location of compiled Blade templates
$cache = __DIR__ . '/cache';
// Initialize BladeOne
$blade = new BladeOne(
    $views,
    $cache,
    BladeOne::MODE_AUTO
);
// Share login information with all Blade views
$blade->share('isLoggedIn', isset($_SESSION['user_id']));
$blade->share(
    'username',
    $_SESSION['username'] ?? ''
);
