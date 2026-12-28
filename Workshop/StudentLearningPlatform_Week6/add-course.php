<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/connect.php';
// Text length without requiring mbstring.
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
$category = '';
$level = 'Beginner';
$duration = '';
// Choose the default section from the button the user clicked.
$courseSection = $_GET['section'] ?? 'popular';
if (!in_array($courseSection, ['popular', 'beginner'], true)) {
    $courseSection = 'popular';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection.
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }
    // Get form values.
    $title = trim($_POST['course_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $level = trim($_POST['level'] ?? 'Beginner');
    $duration = trim($_POST['duration_weeks'] ?? '');
    $courseSection = trim($_POST['course_section'] ?? 'popular');
    // Validate course title.
    if ($title === '' || text_length($title) > 150) {
        $errors[] = 'Course title is required and must not exceed 150 characters.';
    }
    // Validate description.
    if ($description === '') {
        $errors[] = 'Course description is required.';
    }
    // Validate category.
    if ($category === '' || text_length($category) > 100) {
        $errors[] = 'Enter a category (maximum 100 characters).';
    }
    // Validate level.
    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Select a valid course level.';
    }
    // Validate which homepage section should display this course.
    if (!in_array($courseSection, ['popular', 'beginner'], true)) {
        $errors[] = 'Please select a valid course section.';
    }
    // Validate duration.
    if (
        !ctype_digit($duration) ||
        (int) $duration < 1 ||
        (int) $duration > 520
    ) {
        $errors[] = 'Duration must be a whole number between 1 and 520 weeks.';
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
            $errors[] = 'We could not upload your image. Please try again.';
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
                $errors[] = 'Only valid JPG, PNG or WEBP images are allowed.';
            } else {
                $extension = $allowedTypes[$imageInfo[2]];
            }
        }
    }
    // Save image only after all validation passes.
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
    // Insert course into database.
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Courses
                (
                    course_title,
                    description,
                    category,
                    level,
                    course_section,
                    duration_weeks,
                    ThumbnailFile
                )
                VALUES
                (
                    :title,
                    :description,
                    :category,
                    :level,
                    :course_section,
                    :duration,
                    :thumbnail
                )'
            );
            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':category' => $category,
                ':level' => $level,
                ':course_section' => $courseSection,
                ':duration' => (int) $duration,
                ':thumbnail' => $thumbnailName
            ]);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $destination = $courseSection === 'beginner'
                ? 'index.php#beginner-courses'
                : 'index.php#courses';
            header('Location: ' . $destination);
            exit;
        } catch (PDOException $e) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = 'Could not add the course. Please check your details and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course | Tens Education</title>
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
        .form-help {
            color: #555;
            font-size: .9rem;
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
    <h1>Add a Course</h1>
    <p>
        This course will appear in
        <strong><?= $courseSection === 'beginner' ? 'Beginner Courses' : 'Popular Learning Courses' ?></strong>.
    </p>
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
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >
        <input
            type="hidden"
            name="course_section"
            value="<?= htmlspecialchars($courseSection, ENT_QUOTES, 'UTF-8') ?>"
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
                placeholder="Programming, Web Development, Database..."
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
        <label for="file">Course Image (JPG, PNG or WEBP, maximum 2 MB)</label>
        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >
        <span class="form-help">JPG, PNG or WEBP only. Maximum size: 2 MB.</span>
        <div class="course-actions">
            <button class="primary-btn" type="submit">Add Course</button>
            <a href="<?= $courseSection === 'beginner' ? 'index.php#beginner-courses' : 'index.php#courses' ?>">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
