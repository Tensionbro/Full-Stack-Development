<?php
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/blade.php';
$error = '';
$username = '';
// Registration form submitted?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form values.
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    // Validate all fields.
    if ($username === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) > 50) {
        $error = 'Username must not exceed 50 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match. Please try again.';
    } else {
        try {
            // Check whether username already exists.
            $stmt = $pdo->prepare(
                'SELECT id FROM users WHERE username = ?'
            );
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'That username is already taken.';
            } else {
                // Hash the password.
                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );
                // Insert the new user.
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, password)
                     VALUES (?, ?)'
                );
                $stmt->execute([
                    $username,
                    $hash
                ]);
                // Redirect to login page.
                header('Location: login.php');
                exit;
            }
        } catch (PDOException $e) {
            // Handle duplicate username or database errors.
            if ($e->getCode() === '23000') {
                $error = 'That username is already taken.';
            } else {
                error_log($e->getMessage());
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
// Display the Blade registration page.
echo $blade->run('register', [
    'error' => $error,
    'username' => $username
]);