<?php
require __DIR__ . '/connect.php';
$message = '';
$errors = [];
// GET RESOURCE ID FROM URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    die("Invalid resource ID.");
}
// GET CURRENT RESOURCE DETAILS
$stmt = $pdo->prepare(
    "SELECT * FROM Resources WHERE resource_id = :id"
);
$stmt->execute([':id' => $id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$resource) {
    die("Resource not found.");
}
// UPDATE RESOURCE WHEN FORM IS SUBMITTED
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['resource_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $link = trim($_POST['resource_link'] ?? '');
    $courseId = trim($_POST['course_id'] ?? '');
    // Keep existing image by default
    $thumbnailFile = $resource['ThumbnailFile'] ?? null;
    // Validate resource title
    if ($title === '') {
        $errors[] = "Resource title is required.";
    }
    // Image upload settings
    $maxSize = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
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
    // 2. Move new image after validation
    if (!$errors && $mime !== null) {
        $thumbnailFile = bin2hex(random_bytes(16))
                       . '.' . $allowed[$mime];
        $uploadDirectory = __DIR__ . '/uploads/';
        if (!is_dir($uploadDirectory) ||
            !is_writable($uploadDirectory)) {
            $errors[] = "Uploads folder is missing or not writable.";
            $thumbnailFile = $resource['ThumbnailFile'] ?? null;
        } else {
            $uploadedPath = $uploadDirectory . $thumbnailFile;
            if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
                $errors[] = "The image could not be saved.";
                $thumbnailFile = $resource['ThumbnailFile'] ?? null;
                $uploadedPath = null;
            }
        }
    }
    // 3. Update database
    if (!$errors) {
        try {
            $sql = "UPDATE Resources
                    SET resource_title = :title,
                        description = :description,
                        resource_link = :link,
                        course_id = :course_id,
                        ThumbnailFile = :thumbnail
                    WHERE resource_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':description' => $description ?: null,
                ':link' => $link ?: null,
                ':course_id' => $courseId !== '' ? (int)$courseId : null,
                ':thumbnail' => $thumbnailFile,
                ':id' => $id
            ]);
            // 4. Delete old image only after successful update
            $oldThumbnail = $resource['ThumbnailFile'] ?? null;
            if (
                $uploadedPath !== null &&
                !empty($oldThumbnail)
            ) {
                $oldPath = __DIR__ . '/uploads/'
                         . basename($oldThumbnail);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
            // Redirect after successful update
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            // Remove newly uploaded image if database update fails
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = "The resource could not be updated. Please try again.";
        }
    }
    // Keep submitted values if validation fails
    $resource['resource_title'] = $title;
    $resource['description'] = $description;
    $resource['resource_link'] = $link;
    $resource['course_id'] = $courseId;
}
// Display form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Edit Learning Resource</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="section">
        <h2>Edit Learning Resource</h2>
        <p><?= htmlspecialchars($message) ?></p>
        <?php foreach ($errors as $error): ?>
            <p style="color: red;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endforeach; ?>
        <form method="POST"
              enctype="multipart/form-data">
            <label>Resource Title</label>
            <input
                type="text"
                name="resource_title"
                value="<?= htmlspecialchars($resource['resource_title'] ?? '') ?>"
                required
            >
            <label>Description</label>
            <textarea name="description"><?= htmlspecialchars($resource['description'] ?? '') ?></textarea>
            <label>Resource Link</label>
            <input
                type="url"
                name="resource_link"
                value="<?= htmlspecialchars($resource['resource_link'] ?? '') ?>"
            >
            <label>Course ID</label>
            <input
                type="number"
                name="course_id"
                min="1"
                value="<?= htmlspecialchars((string)($resource['course_id'] ?? '')) ?>"
            >
            <label>Current Thumbnail</label>
            <?php if (!empty($resource['ThumbnailFile'])): ?>
                <p>
                    <img
                        src="uploads/<?= htmlspecialchars(basename($resource['ThumbnailFile'])) ?>"
                        alt="Current resource image"
                        style="max-width: 150px; height: auto;"
                    >
                </p>
            <?php else: ?>
                <p>No image uploaded yet.</p>
            <?php endif; ?>
            <label for="file">
                Change Image (JPG, PNG or WEBP, maximum 2 MB)
            </label>
            <input
                type="file"
                id="file"
                name="file"
                accept="image/jpeg,image/png,image/webp"
            >
            <button type="submit">
                Update Resource
            </button>
        </form>
        <p>
            <a href="index.php">Back to Home</a>
        </p>
    </main>
</body>
</html>
