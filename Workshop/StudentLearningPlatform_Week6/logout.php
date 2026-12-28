<?php

require_once __DIR__ . '/session_config.php';

// Remove all session variables.
session_unset();

// Destroy the current session.
session_destroy();

// Redirect to login page.
header('Location: login.php');
exit;

?>