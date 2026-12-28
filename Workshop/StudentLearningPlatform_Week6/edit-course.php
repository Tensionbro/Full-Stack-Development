<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/connect.php';
function text_length(string $value): int
{
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}
// Validate the course ID.
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php#courses');
    exit;
}
// Load the existing course, including its homepage section.
$find = $pdo->prepare(
    'SELECT course_id, course_title, description, category,
            level, course_section, duration_weeks, ThumbnailFile
     FROM Courses
     WHERE course_id = :id'
);
$find->execute([':id' => $id]);
$course = $find->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    http_response_code(404);
    exit('Course not found.');
}
// Create a CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$errors = [];
$title = (string) $course['course_title'];
$description = (string) ($course['description'] ?? '');
$category = (string) ($course['category'] ?? '');
$level = (string) ($course['level'] ?? 'Beginner');
$courseSection = (string) ($course['course_section'] ?? 'popular');
$duration = (string) ($course['duration_weeks'] ?? '');
if (!in_array($courseSection, ['popular', 'beginner'], true)) {
    $courseSection = 'popular';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify the form token.
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token'])
    ) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }
    // Read submitted values.
    $title = trim((string) ($_POST['course_title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $level = trim((string) ($_POST['level'] ?? ''));
    $courseSection = trim((string) ($_POST['course_section'] ?? ''));
    $duration = trim((string) ($_POST['duration_weeks'] ?? ''));
    // Validate title.
    if ($title === '' || text_length($title) > 150) {
        $errors[] = 'Course title is required and must not exceed 150 characters.';
    }
    // Description is mandatory.
    if ($description === '') {
        $errors[] = 'Course description is required.';
    }
    // Validate category.
    if ($category === '' || text_length($category) > 100) {
        $errors[] = 'Enter a category (maximum 100 characters).';
    }
    // Validate difficulty level.
    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Select a valid course level.';
    }
    // Validate the homepage section separately from the difficulty level.
    if (!in_array($courseSection, ['popular', 'beginner'], true)) {
        $errors[] = 'Select a valid display section.';
    }
    // Validate duration.
    if (!ctype_digit($duration) || (int) $duration < 1 || (int) $duration > 520) {
        $errors[] = 'Duration must be a whole number between 1 and 520 weeks.';
    }
    // Secure optional image upload.
    $maxSize = 2 * 1024 * 1024;
    $allowedTypes = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp'
    ];
    $thumbnailFile = null;
    $uploadedPath = null;
    $extension = null;
    $uploadDir = __DIR__ . '/uploads';
    $file = $_FILES['file'] ?? null;
    if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'Image size exceeds 2 MB. Please choose a smaller image.';
        } elseif ($uploadError !== UPLOAD_ERR_OK) {
            $errors[] = 'We could not upload your image. Please try again.';
        } elseif (!isset($file['size'], $file['tmp_name']) || (int) $file['size'] > $maxSize) {
            $errors[] = 'Image size exceeds 2 MB. Please choose a smaller image.';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Invalid uploaded file.';
        } else {
            $imageInfo = @getimagesize($file['tmp_name']);
            if ($imageInfo === false || !isset($allowedTypes[$imageInfo[2]])) {
                $errors[] = 'Only valid JPG, PNG or WEBP images are allowed.';
            } else {
                $extension = $allowedTypes[$imageInfo[2]];
            }
        }
    }
    // Move the new image only after all validation succeeds.
    if (!$errors && $extension !== null) {
        if (
            !is_dir($uploadDir) &&
            !mkdir($uploadDir, 0755, true) &&
            !is_dir($uploadDir)
        ) {
            $errors[] = 'Could not create the uploads directory.';
        }
        if (!$errors) {
            $thumbnailFile = bin2hex(random_bytes(16)) . '.' . $extension;
            $uploadedPath = $uploadDir . '/' . $thumbnailFile;
            if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
                $errors[] = 'Could not save the uploaded image.';
                $thumbnailFile = null;
                $uploadedPath = null;
            }
        }
    }
    // Update the database after validation and upload.
    if (!$errors) {
        try {
            $update = $pdo->prepare(
                'UPDATE Courses
                 SET course_title = :title,
                     description = :description,
                     category = :category,
                     level = :level,
                     course_section = :course_section,
                     duration_weeks = :duration,
                     ThumbnailFile = COALESCE(:thumbnail, ThumbnailFile)
                 WHERE course_id = :id'
            );
            $update->execute([
                ':title' => $title,
                ':description' => $description,
                ':category' => $category,
                ':level' => $level,
                ':course_section' => $courseSection,
                ':duration' => (int) $duration,
                ':thumbnail' => $thumbnailFile,
                ':id' => $id
            ]);
            // Remove the old image only after the database update succeeds.
            if ($thumbnailFile !== null && !empty($course['ThumbnailFile'])) {
                $oldPath = $uploadDir . '/' . basename((string) $course['ThumbnailFile']);
                if (is_file($oldPath) && !unlink($oldPath)) {
                    error_log('Could not delete old course image: ' . $oldPath);
                }
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $destination = $courseSection === 'beginner'
                ? 'index.php#beginner-courses'
                : 'index.php#courses';
            header('Location: ' . $destination);
            exit;
        } catch (Throwable $e) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = 'Could not update the course. Please check your details and try again.';
        }
    } elseif ($uploadedPath !== null && is_file($uploadedPath)) {
        // Do not leave an uploaded file behind when another validation fails.
        unlink($uploadedPath);
    }
}
$currentThumbnail = !empty($course['ThumbnailFile'])
    ? basename((string) $course['ThumbnailFile'])
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course | Tens Education</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .course-form-wrap {
            max-width: 760px;
            margin: 40px auto;
            padding: 28px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 22px #15284a14;
        }
        .course-form {
            display: grid;
            gap: 15px;
        }
        .course-form label {
            display: grid;
            gap: 7px;
            font-weight: 600;
        }
        .course-form input,
        .course-form textarea,
        .course-form select {
            box-sizing: border-box;
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font: inherit;
        }
        .course-form textarea {
            min-height: 120px;
        }
        .course-errors {
            padding: 12px 18px;
            background: #ffe8e8;
            color: #8b1e1e;
            border-radius: 8px;
        }
        .course-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        .current-course-image {
            width: 200px;
            max-width: 100%;
            height: 130px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        .image-note {
            font-size: 13px;
            color: #64748b;
            font-weight: normal;
        }
        @media (max-width: 600px) {
            .course-form-wrap {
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
<main class="course-form-wrap">
    <p class="subtitle">COURSE MANAGEMENT</p>
    <h1>Edit Course</h1>
    <p>Update the course details and save your changes.</p>
    <?php if ($errors): ?>
        <div class="course-errors" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form class="course-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int) $course['course_id'] ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >
        <label>
            Course title *
            <input
                type="text"
                name="course_title"
                maxlength="150"
                required
                value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
            >
        </label>
        <label>
            Description *
            <textarea name="description" required><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
        </label>
        <label>
            Category *
            <input
                type="text"
                name="category"
                maxlength="100"
                required
                value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
            >
        </label>
        <label>
            Level *
            <select name="level" required>
                <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $option): ?>
                    <option
                        value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $level === $option ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Display section *
            <select name="course_section" required>
                <option value="popular" <?= $courseSection === 'popular' ? 'selected' : '' ?>>Popular Learning Courses</option>
                <option value="beginner" <?= $courseSection === 'beginner' ? 'selected' : '' ?>>Beginner Courses</option>
            </select>
        </label>
        <label>
            Duration (weeks) *
            <input
                type="number"
                name="duration_weeks"
                min="1"
                max="520"
                required
                value="<?= htmlspecialchars($duration, ENT_QUOTES, 'UTF-8') ?>"
            >
        </label>
        <label>
            Current course image
            <?php if ($currentThumbnail !== ''): ?>
                <img
                    class="current-course-image"
                    src="uploads/<?= htmlspecialchars($currentThumbnail, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Current course image"
                >
            <?php else: ?>
                <span class="image-note">No course image has been uploaded yet.</span>
            <?php endif; ?>
        </label>
        <label>
            Replace course image
            <input
                type="file"
                id="file"
                name="file"
                accept="image/jpeg,image/png,image/webp"
            >
            <span class="image-note">
                JPG, PNG or WEBP. Maximum file size: 2 MB.
                Leave empty to keep the current image.
            </span>
        </label>
        <div class="course-actions">
            <button class="primary-btn" type="submit">Save Changes</button>
            <a href="<?= $courseSection === 'beginner' ? 'index.php#beginner-courses' : 'index.php#courses' ?>">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
