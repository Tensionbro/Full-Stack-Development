<?php
require __DIR__ . '/connect.php';
$message = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['resource_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $link = trim($_POST['resource_link'] ?? '');
    $courseId = trim($_POST['course_id'] ?? '');
    // Validate resource title
    if ($title === '') {
        $errors[] = "Resource title is required.";
    }
    // Secure image upload settings
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    $thumbnailFile = null;
    $uploadedPath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;
    // 1. Validate uploaded image
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "The upload failed. Please try again.";
        } elseif ($file['size'] > $maxSize) {
            $errors[] = "File is too large (maximum 2 MB).";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = "Only JPG, PNG or WEBP images are allowed.";
                $mime = null;
            }
        }
    }
    // 2. Move image only after validation
    if (!$errors && $mime !== null) {
        $thumbnailFile = bin2hex(random_bytes(16))
                       . '.' . $allowed[$mime];
        $uploadDirectory = __DIR__ . '/uploads/';
        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            $errors[] = "Uploads folder is missing or not writable.";
            $thumbnailFile = null;
        } else {
            $uploadedPath = $uploadDirectory . $thumbnailFile;
            if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
                $errors[] = "The image could not be saved.";
                $thumbnailFile = null;
                $uploadedPath = null;
            }
        }
    }
    // 3. Save resource to database
    if (!$errors) {
        try {
            $sql = "INSERT INTO Resources
                    (resource_title, description, resource_link,
                     course_id, ThumbnailFile)
                    VALUES
                    (:title, :description, :link,
                     :course_id, :thumbnail)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':description' => $description ?: null,
                ':link' => $link ?: null,
                ':course_id' => $courseId !== '' ? (int)$courseId : null,
                ':thumbnail' => $thumbnailFile
            ]);
            $message = "Resource added successfully!";
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            // Remove uploaded image if database insert fails
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = "The resource could not be saved. Please try again.";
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
    <title>Add Learning Resource</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="section">
        <h2>Add New Learning Resource</h2>
        <p><?= htmlspecialchars($message) ?></p>
        <?php foreach ($errors as $error): ?>
            <p style="color: red;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endforeach; ?>
        <form method="POST"
              action=""
              enctype="multipart/form-data">
            <label>Resource Title</label>
            <input
                type="text"
                name="resource_title"
                required
            >
            <label>Description</label>
            <textarea name="description"></textarea>
            <label>Resource Link</label>
            <input
                type="url"
                name="resource_link"
            >
            <label>Course ID</label>
            <input
                type="number"
                name="course_id"
                min="1"
            >
            <label for="file">
                Image (JPG, PNG or WEBP, maximum 2 MB)
            </label>
            <input
                type="file"
                id="file"
                name="file"
                accept="image/jpeg,image/png,image/webp"
            >
            <button type="submit">
                Add Resource
            </button>
        </form>
        <p>
            <a href="index.php">Back to Home</a>
        </p>
    </main>
</body>
</html>
