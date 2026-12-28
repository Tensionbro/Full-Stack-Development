<?php
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/connect.php';
// If already logged in, go to homepage.
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form values.
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        // Find the user in the database.
        $stmt = $pdo->prepare(
            'SELECT id, username, password
             FROM users
             WHERE username = ?'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        // Verify the password.
        if (
            $user &&
            password_verify($password, $user['password'])
        ) {
            // Regenerate session ID after successful login.
            session_regenerate_id(true);
            // Store user information in the session.
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            // Redirect to homepage.
            header('Location: index.php');
            exit;
        } else {
            // Same error for incorrect username or password.
            $error = 'Incorrect username or password.';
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
    <title>Login | Tens Education</title>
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
    <p class="subtitle">WELCOME BACK</p>
    <h1>Login to Your Account</h1>
    <p>
        Enter your account details to continue learning.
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
                autocomplete="current-password"
                required
                placeholder="Enter your password"
            >
        </label>
        <button type="submit" class="primary-btn">
            Login
        </button>
    </form>
    <div class="account-links">
        <p>
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>
        <a href="index.php">← Back to Home</a>
    </div>
</main>
</body>
</html>