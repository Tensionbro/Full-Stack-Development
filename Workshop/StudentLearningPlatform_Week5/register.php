<?php
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/connect.php';
$error = '';
$username = '';
// Registration form submitted?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form values.
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    // Validate username and password.
    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) > 50) {
        $error = 'Username must not exceed 50 characters.';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Register | Tens Education</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .account-form-wrap {
            max-width: 500px;
            margin: 60px auto;
            padding: 35px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 22px #15284a14;
        }
        .account-form {
            display: grid;
            gap: 18px;
            margin-top: 25px;
        }
        .account-form label {
            display: grid;
            gap: 8px;
            font-weight: 600;
        }
        .account-form input {
            width: 100%;
            box-sizing: border-box;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font: inherit;
        }
        .account-form input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px #2563eb20;
        }
        .account-error {
            padding: 13px 18px;
            background: #ffe8e8;
            color: #8b1e1e;
            border-radius: 8px;
            margin-top: 20px;
        }
        .account-links {
            margin-top: 22px;
            text-align: center;
        }
        .account-links a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }
        .account-links a:hover {
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .account-form-wrap {
                margin: 25px 12px;
                padding: 22px;
            }
        }
    </style>
</head>
<body>
<header class="header">
    <div class="logo">🎓 Tens Education</div>
    <nav class="navbar">
        <a href="index.php#home">Home</a>
        <a href="index.php#courses">Courses</a>
        <a href="index.php#resources">Resources</a>
    </nav>
</header>
<main class="account-form-wrap">
    <p class="subtitle">JOIN TENS EDUCATION</p>
    <h1>Create Your Account</h1>
    <p>
        Register to access the Student Learning Resource Platform.
    </p>
    <?php if ($error): ?>
        <div class="account-error" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form class="account-form" method="post">
        <label for="username">
            Username
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                autocomplete="username"
                required
                value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Enter your username"
            >
        </label>
        <label for="password">
            Password
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="new-password"
                required
                placeholder="Create your password"
            >
        </label>
        <button type="submit" class="primary-btn">
            Register
        </button>
    </form>
    <div class="account-links">
        <p>
            Already have an account?
            <a href="login.php">Login here</a>
        </p>
        <a href="index.php">← Back to Home</a>
    </div>
</main>
</body>
</html>
