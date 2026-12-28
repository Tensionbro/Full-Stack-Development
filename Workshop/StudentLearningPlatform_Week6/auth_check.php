<?php

// Start or resume the secure session.
require_once __DIR__ . '/session_config.php';

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Redirect logged-out users to login.
    header('Location: login.php');

    exit;
}

?>