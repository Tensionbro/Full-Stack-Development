<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/connect.php';
// Validate resource ID.
$id = filter_var(
    $_GET['id'] ?? $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);
if (!$id || $id < 1) {
    header('Location: index.php#resources');
    exit;
}
// Fetch resource details.
$stmt = $pdo->prepare(
    'SELECT resource_id, resource_title, ThumbnailFile
     FROM Resources
     WHERE resource_id = :id'
);
$stmt->execute([':id' => $id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$resource) {
    http_response_code(404);
    exit('Resource not found.');
}
// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token.
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid form submission. Please go back and try again.';
    } else {
        try {
            $pdo->beginTransaction();
            // Delete resource from database.
            $delete = $pdo->prepare(
                'DELETE FROM Resources
                 WHERE resource_id = :id'
            );
            $delete->execute([':id' => $id]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Resource deletion failed.');
            }
            // Commit database changes.
            $pdo->commit();
            // Delete associated thumbnail after successful deletion.
            if (!empty($resource['ThumbnailFile'])) {
                $filename = basename($resource['ThumbnailFile']);
                $thumbnailPath = __DIR__ . '/uploads/' . $filename;
                if (is_file($thumbnailPath) && !unlink($thumbnailPath)) {
                    error_log(
                        'Could not delete resource thumbnail: ' . $thumbnailPath
                    );
                }
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php#resources');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Could not delete this resource. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Resource | Tens Education</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .delete-box {
            max-width: 600px;
            margin: 70px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .10);
        }
        .delete-error {
            padding: 12px;
            margin: 15px 0;
            color: #8b1e1e;
            background: #ffe8e8;
            border-radius: 7px;
        }
        .delete-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-top: 24px;
            flex-wrap: wrap;
        }
        .cancel-btn {
            display: inline-block;
            padding: 10px 18px;
            border: 1px solid #777;
            border-radius: 6px;
            color: #333;
            text-decoration: none;
        }
        .cancel-btn:hover {
            background: #f3f3f3;
        }
        .delete-btn {
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            background: #c62828;
            color: #fff;
            font: inherit;
            cursor: pointer;
        }
        .delete-btn:hover {
            background: #a51e1e;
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
        <a href="logout.php">Logout</a>
    </nav>
</header>
<main class="delete-box">
    <p class="subtitle">RESOURCE MANAGEMENT</p>
    <h1>Delete Learning Resource</h1>
    <p>Are you sure you want to delete this resource?</p>
    <h3>
        <?= htmlspecialchars($resource['resource_title'], ENT_QUOTES, 'UTF-8') ?>
    </h3>
    <p>This action cannot be undone.</p>
    <?php if ($error !== ''): ?>
        <div class="delete-error" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form method="post" action="delete-resources.php">
        <input type="hidden" name="id" value="<?= (int) $resource['resource_id'] ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >
        <div class="delete-actions">
            <button type="submit" class="delete-btn">
                Yes, Delete Resource
            </button>
            <a class="cancel-btn" href="index.php#resources">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
