<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/connect.php';
function text_length(string $value): int
{
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}
// Validate resource ID.
$id = filter_var(
    $_GET['id'] ?? $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);
if ($id === false || $id < 1) {
    header('Location: index.php#resources');
    exit;
}
// Fetch the existing resource.
$find = $pdo->prepare(
    'SELECT resource_id, resource_title, description,
            resource_link, course_id, ThumbnailFile
     FROM Resources
     WHERE resource_id = :id'
);
$find->execute([':id' => $id]);
$resource = $find->fetch(PDO::FETCH_ASSOC);
if (!$resource) {
    http_response_code(404);
    exit('Resource not found.');
}
// Generate a CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Initial form values.
$errors = [];
$title = $resource['resource_title'] ?? '';
$description = $resource['description'] ?? '';
$link = $resource['resource_link'] ?? '';
$courseId = $resource['course_id'] === null
    ? ''
    : (string) $resource['course_id'];
$currentThumbnail = $resource['ThumbnailFile'] ?? null;
// Load available courses for the dropdown.
try {
    $courseStmt = $pdo->query(
        'SELECT course_id, course_title
         FROM Courses
         ORDER BY course_title'
    );
    $courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Unable to load courses. Please try again.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check CSRF token.
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }
    // Get submitted form values.
    $title = trim($_POST['resource_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $link = trim($_POST['resource_link'] ?? '');
    $courseId = trim($_POST['course_id'] ?? '');
    // Validate title.
    if ($title === '') {
        $errors[] = 'Resource title is required.';
    } elseif (text_length($title) > 150) {
        $errors[] = 'Resource title must not exceed 150 characters.';
    }
    // Validate description: it is mandatory.
    if ($description === '') {
        $errors[] = 'Resource description is required.';
    } elseif (text_length($description) > 65535) {
        $errors[] = 'Description is too long.';
    }
    // Validate resource link.
    if ($link !== '') {
        if (
            !filter_var($link, FILTER_VALIDATE_URL) ||
            !in_array(
                strtolower(parse_url($link, PHP_URL_SCHEME) ?? ''),
                ['http', 'https'],
                true
            )
        ) {
            $errors[] = 'Enter a valid HTTP or HTTPS resource link.';
        } elseif (text_length($link) > 500) {
            $errors[] = 'Resource link must not exceed 500 characters.';
        }
    }
    // Validate the selected course, if one was selected.
    if ($courseId !== '' && !ctype_digit($courseId)) {
        $errors[] = 'Please select a valid course.';
    } elseif ($courseId !== '') {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM Courses WHERE course_id = ?'
        );
        $check->execute([(int) $courseId]);
        if (!(int) $check->fetchColumn()) {
            $errors[] = 'The selected course does not exist.';
        }
    }
    // Image upload settings.
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowedTypes = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp'
    ];
    $newThumbnail = null;
    $savedPath = null;
    $extension = null;
    $uploadDirectory = __DIR__ . '/uploads';
    $file = $_FILES['file'] ?? null;
    // Validate a newly selected image. No file is required when editing.
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if (
            $file['error'] === UPLOAD_ERR_INI_SIZE ||
            $file['error'] === UPLOAD_ERR_FORM_SIZE
        ) {
            $errors[] = 'Image size exceeds 2 MB. Please choose a smaller image.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The image could not be uploaded. Please try again.';
        } elseif (
            !isset($file['size'], $file['tmp_name']) ||
            $file['size'] > $maxSize
        ) {
            $errors[] = 'Image size exceeds 2 MB. Please choose a smaller image.';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'The selected file is not a valid uploaded file.';
        } else {
            $imageInfo = @getimagesize($file['tmp_name']);
            if (
                $imageInfo === false ||
                !isset($allowedTypes[$imageInfo[2]])
            ) {
                $errors[] = 'Invalid image format. Please upload JPG, PNG or WEBP only.';
            } else {
                $extension = $allowedTypes[$imageInfo[2]];
                $newThumbnail = bin2hex(random_bytes(16)) . '.' . $extension;
            }
        }
    }
    // Save the new image and update the database only when validation passes.
    if (!$errors) {
        try {
            // Save a new image only when the user selected one.
            if ($newThumbnail !== null) {
                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true) &&
                    !is_dir($uploadDirectory)
                ) {
                    throw new RuntimeException('Could not create the uploads folder.');
                }
                $savedPath = $uploadDirectory . '/' . $newThumbnail;
                if (!move_uploaded_file($file['tmp_name'], $savedPath)) {
                    throw new RuntimeException('Could not save the uploaded image.');
                }
            }
            // Keep the existing image when no new image was uploaded.
            $thumbnailToSave = $newThumbnail ?? $currentThumbnail;
            $update = $pdo->prepare(
                'UPDATE Resources
                 SET resource_title = :title,
                     description = :description,
                     resource_link = :link,
                     course_id = :course_id,
                     ThumbnailFile = :thumbnail
                 WHERE resource_id = :id'
            );
            $update->execute([
                ':title' => $title,
                ':description' => $description,
                ':link' => $link !== '' ? $link : null,
                ':course_id' => $courseId !== '' ? (int) $courseId : null,
                ':thumbnail' => $thumbnailToSave,
                ':id' => $id
            ]);
            // Delete the old image only after the database update succeeds.
            if (
                $newThumbnail !== null &&
                !empty($currentThumbnail) &&
                $currentThumbnail !== $newThumbnail
            ) {
                $oldPath = $uploadDirectory . '/' . basename($currentThumbnail);
                if (is_file($oldPath) && !unlink($oldPath)) {
                    error_log('Could not delete old resource image: ' . $oldPath);
                }
            }
            // Rotate the CSRF token after a successful update.
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php#resources');
            exit;
        } catch (Throwable $e) {
            // Remove a newly uploaded file if the database update failed.
            if ($savedPath !== null && is_file($savedPath)) {
                unlink($savedPath);
            }
            error_log($e->getMessage());
            $errors[] = 'Could not update the resource. Please check your details and try again.';
        }
    }
}
// Prepare the current image filename for safe display.
$currentThumbnailName = '';
if (!empty($currentThumbnail)) {
    $currentThumbnailName = basename($currentThumbnail);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resource | Tens Education</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .edit-form-wrap {
            max-width: 760px;
            margin: 40px auto;
            padding: 28px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 22px #15284a14;
        }
        .edit-resource-form {
            display: grid;
            gap: 16px;
        }
        .edit-resource-form label {
            display: grid;
            gap: 7px;
            font-weight: 600;
        }
        .edit-resource-form input,
        .edit-resource-form textarea,
        .edit-resource-form select {
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
            border: 1px solid #bbb;
            border-radius: 7px;
            font: inherit;
        }
        .edit-resource-form textarea {
            min-height: 120px;
            resize: vertical;
        }
        .edit-errors {
            padding: 12px 18px;
            background: #ffe8e8;
            color: #8b1e1e;
            border-radius: 7px;
        }
        .edit-actions {
            display: flex;
            gap: 14px;
            align-items: center;
            flex-wrap: wrap;
        }
        .form-help {
            color: #555;
            font-size: .9rem;
            font-weight: normal;
        }
        .current-thumbnail {
            width: 200px;
            max-width: 100%;
            height: 130px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        @media (max-width: 600px) {
            .edit-form-wrap {
                margin: 20px 12px;
                padding: 20px;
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
        <a href="logout.php">Logout</a>
    </nav>
</header>
<main class="edit-form-wrap">
    <p class="subtitle">RESOURCE MANAGEMENT</p>
    <h1>Edit Learning Resource</h1>
    <p>Update the details below and save your changes.</p>
    <?php if ($errors): ?>
        <div class="edit-errors" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form class="edit-resource-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >
        <label for="resource_title">Resource title *</label>
        <input
            type="text"
            id="resource_title"
            name="resource_title"
            maxlength="150"
            required
            value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
        >
        <label for="description">Description *</label>
        <textarea id="description" name="description" required><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
        <label for="resource_link">Resource link</label>
        <input
            type="url"
            id="resource_link"
            name="resource_link"
            maxlength="500"
            placeholder="https://example.com"
            value="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>"
        >
        <label for="course_id">Course</label>
        <select id="course_id" name="course_id">
            <option value="">-- No course assigned --</option>
            <?php foreach ($courses as $course): ?>
                <option
                    value="<?= (int) $course['course_id'] ?>"
                    <?= (string) $courseId === (string) $course['course_id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($course['course_title'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Current thumbnail</label>
        <?php if ($currentThumbnailName !== ''): ?>
            <img
                class="current-thumbnail"
                src="uploads/<?= htmlspecialchars($currentThumbnailName, ENT_QUOTES, 'UTF-8') ?>"
                alt="Current resource thumbnail"
            >
        <?php else: ?>
            <p class="form-help">No thumbnail has been uploaded for this resource.</p>
        <?php endif; ?>
        <label for="file">Replace thumbnail (optional)</label>
        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >
        <span class="form-help">
            JPG, PNG or WEBP. Maximum size: 2 MB.
            Leave empty to keep the current image.
        </span>
        <div class="edit-actions">
            <button type="submit" class="primary-btn">Save Changes</button>
            <a href="index.php#resources">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
