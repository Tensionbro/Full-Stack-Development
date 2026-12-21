<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';
// 1. Get and validate resource ID
$id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);
if ($id === false || $id === null || $id < 1) {
    header('Location: index.php');
    exit;
}
// 2. Fetch resource from database
$stmt = $pdo->prepare("
    SELECT resource_id, resource_title, ThumbnailFile
    FROM Resources
    WHERE resource_id = :id
");
$stmt->execute(['id' => $id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);
// 3. Check whether resource exists
if (!$resource) {
    exit('Resource not found.');
}
$error = '';
// 4. Delete only when confirmation form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare("
            DELETE FROM Resources
            WHERE resource_id = :id
        ");
        $del->execute(['id' => $id]);
        // 5. Delete associated image after database deletion
        if (!empty($resource['ThumbnailFile'])) {
            $path = __DIR__ . '/uploads/'
                  . basename($resource['ThumbnailFile']);
            if (is_file($path)) {
                unlink($path);
            }
        }
        // 6. Return to resources section
        header('Location: index.php#resources');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This resource could not be deleted. It may still be in use.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Delete Resource</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="section">
        <h1>Delete Resource</h1>
        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>
        <p>
            Are you sure you want to delete this resource?
        </p>
        <h3>
            <?= htmlspecialchars($resource['resource_title']) ?>
        </h3>
        <form method="POST">
            <button type="submit">
                Yes, Delete
            </button>
            <a href="index.php#resources">
                Cancel
            </a>
        </form>
    </main>
</body>
</html>
