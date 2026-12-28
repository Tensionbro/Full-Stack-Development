<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/connect.php';
function text_length(string $value): int
{
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}
// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$errors = [];
$title = '';
$description = '';
$link = '';
$courseId = '';
// Load available courses.
try {
    $courseStmt = $pdo->query(
        'SELECT course_id, course_title
         FROM Courses
         ORDER BY course_title'
    );
    $courses = $courseStmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Unable to load courses. Please try again.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection.
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Invalid form submission. Refresh the page and try again.';
    }
    // Get form values.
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
    // Validate link.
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
    // Validate selected course.
    if ($courseId !== '' && !ctype_digit($courseId)) {
        $errors[] = 'Please select a valid course.';
    } elseif ($courseId !== '') {
        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM Courses
             WHERE course_id = ?'
        );
        $check->execute([(int) $courseId]);
        if (!(int) $check->fetchColumn()) {
            $errors[] = 'The selected course does not exist.';
        }
    }
    // Secure image upload.
    $maxSize = 2 * 1024 * 1024;
    $allowedTypes = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp'
    ];
    $thumbnailName = null;
    $uploadedPath = null;
    $extension = null;
    $uploadDirectory = __DIR__ . '/uploads';
    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if (
            $file['error'] === UPLOAD_ERR_INI_SIZE ||
            $file['error'] === UPLOAD_ERR_FORM_SIZE
        ) {
            $errors[] = 'Image size exceeds 2 MB. Please choose a smaller image.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The image could not be uploaded. Please try again.';
        } elseif (!isset($file['size'], $file['tmp_name'])) {
            $errors[] = 'Unable to verify the uploaded image. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'Image size exceeds 2 MB. Please choose a smaller image.';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Invalid uploaded file.';
        } else {
            $imageInfo = @getimagesize($file['tmp_name']);
            if (
                $imageInfo === false ||
                !isset($allowedTypes[$imageInfo[2]])
            ) {
                $errors[] = 'Invalid image format. Please upload JPG, PNG or WEBP only.';
            } else {
                $extension = $allowedTypes[$imageInfo[2]];
            }
        }
    }
    // Save image after validation.
    if (!$errors && $extension !== null) {
        $thumbnailName = bin2hex(random_bytes(16)) . '.' . $extension;
        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            $errors[] = 'Could not create uploads folder.';
            $thumbnailName = null;
        }
        if (!$errors) {
            $uploadedPath = $uploadDirectory . '/' . $thumbnailName;
            if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
                $errors[] = 'The image could not be saved. Check folder permissions.';
                $thumbnailName = null;
                $uploadedPath = null;
            }
        }
    }
    // Insert resource.
    if (!$errors) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO Resources
                (
                    resource_title,
                    description,
                    resource_link,
                    course_id,
                    ThumbnailFile
                )
                VALUES
                (
                    :title,
                    :description,
                    :link,
                    :course_id,
                    :thumbnail
                )'
            );
            $insert->execute([
                ':title' => $title,
                ':description' => $description,
                ':link' => $link !== '' ? $link : null,
                ':course_id' => $courseId !== '' ? (int) $courseId : null,
                ':thumbnail' => $thumbnailName
            ]);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php#resources');
            exit;
        } catch (PDOException $e) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = 'Could not add the resource. Please check your details and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Resource | Tens Education</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .add-form-wrap {
            max-width: 760px;
            margin: 40px auto;
            padding: 28px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 22px #15284a14;
        }
        .add-resource-form {
            display: grid;
            gap: 16px;
        }
        .add-resource-form label {
            display: grid;
            gap: 7px;
            font-weight: 600;
        }
        .add-resource-form input,
        .add-resource-form textarea,
        .add-resource-form select {
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
            border: 1px solid #bbb;
            border-radius: 7px;
            font: inherit;
        }
        .add-resource-form textarea {
            min-height: 120px;
            resize: vertical;
        }
        .add-errors {
            padding: 12px 18px;
            background: #ffe8e8;
            color: #8b1e1e;
            border-radius: 7px;
        }
        .add-actions {
            display: flex;
            gap: 14px;
            align-items: center;
            flex-wrap: wrap;
        }
        .form-help {
            color: #555;
            font-size: .9rem;
        }
        @media (max-width: 600px) {
            .add-form-wrap {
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
<main class="add-form-wrap">
    <p class="subtitle">RESOURCE MANAGEMENT</p>
    <h1>Add a Learning Resource</h1>
    <p>Complete the form to add a resource to your learning platform.</p>
    <?php if ($errors): ?>
        <div class="add-errors" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form class="add-resource-form" method="post" enctype="multipart/form-data">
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
        <textarea
            id="description"
            name="description"
            required
        ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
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
        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >
        <span class="form-help">JPG, PNG or WEBP only. Maximum size: 2 MB.</span>
        <div class="add-actions">
            <button type="submit" class="primary-btn">Add Resource</button>
            <a href="index.php#resources">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
