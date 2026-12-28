<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/connect.php';
// Validate course ID.
$id = filter_var(
    $_GET['id'] ?? $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);
if (!$id || $id < 1) {
    header('Location: index.php#courses');
    exit;
}
// Fetch course details.
$find = $pdo->prepare(
    'SELECT course_id, course_title, course_section, ThumbnailFile
     FROM Courses
     WHERE course_id = :id'
);
$find->execute([':id' => $id]);
$course = $find->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    http_response_code(404);
    exit('Course not found.');
}
// Return to the same homepage section after cancellation or deletion.
$courseSection = (string) ($course['course_section'] ?? 'popular');
if (!in_array($courseSection, ['popular', 'beginner'], true)) {
    $courseSection = 'popular';
}
$returnUrl = $courseSection === 'beginner'
    ? 'index.php#beginner-courses'
    : 'index.php#courses';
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
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {
        try {
            $pdo->beginTransaction();
            // Keep resources but remove their course assignment.
            $unlink = $pdo->prepare(
                'UPDATE Resources
                 SET course_id = NULL
                 WHERE course_id = :id'
            );
            $unlink->execute([':id' => $id]);
            // Delete course.
            $delete = $pdo->prepare(
                'DELETE FROM Courses
                 WHERE course_id = :id'
            );
            $delete->execute([':id' => $id]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Course deletion failed.');
            }
            // Commit database changes.
            $pdo->commit();
            // Delete thumbnail after successful database deletion.
            if (!empty($course['ThumbnailFile'])) {
                $filename = basename($course['ThumbnailFile']);
                $imagePath = __DIR__ . '/uploads/' . $filename;
                if (is_file($imagePath) && !unlink($imagePath)) {
                    error_log('Could not delete course thumbnail: ' . $imagePath);
                }
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ' . $returnUrl);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Could not delete this course. Please check the database relationship and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course | Tens Education</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .delete-course-box {
            max-width: 600px;
            margin: 70px auto;
            padding: 30px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 22px #15284a14;
        }
        .delete-course-error {
            padding: 12px;
            background: #ffe8e8;
            color: #8b1e1e;
            border-radius: 8px;
            margin: 15px 0;
        }
        .delete-course-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-top: 24px;
            flex-wrap: wrap;
        }
        .delete-course-btn {
            padding: 11px 17px;
            border: 0;
            border-radius: 7px;
            background: #c62828;
            color: #fff;
            font: inherit;
            cursor: pointer;
        }
        .delete-course-btn:hover {
            background: #a51e1e;
        }
        .cancel-course-btn {
            padding: 10px 17px;
            border: 1px solid #aaa;
            border-radius: 7px;
            color: #333;
            text-decoration: none;
        }
        .cancel-course-btn:hover {
            background: #f3f3f3;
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
<main class="delete-course-box">
    <p class="subtitle">COURSE MANAGEMENT</p>
    <h1>Delete Course</h1>
    <p>Are you sure you want to delete this course?</p>
    <h3>
        <?= htmlspecialchars($course['course_title'], ENT_QUOTES, 'UTF-8') ?>
    </h3>
    <p>
        Any learning resources assigned to this course will remain
        in the database, but their course assignment will be cleared.
    </p>
    <?php if ($error !== ''): ?>
        <div class="delete-course-error" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="id" value="<?= (int) $course['course_id'] ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >
        <div class="delete-course-actions">
            <button type="submit" class="delete-course-btn">
                Yes, Delete Course
            </button>
            <a class="cancel-course-btn" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
