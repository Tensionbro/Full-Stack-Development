<?php
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/connect.php';
// --------------------------------------------------
// LEARNING RESOURCES: SEARCH, FILTER AND PAGINATION
// --------------------------------------------------
$search = trim((string) ($_GET['q'] ?? ''));
$courseId = filter_var($_GET['course'] ?? '', FILTER_VALIDATE_INT);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 3;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'r.resource_title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($courseId !== false && $courseId > 0) {
    $where[] = 'r.course_id = :course';
    $params['course'] = $courseId;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = '
    FROM Resources AS r
    LEFT JOIN Courses AS c ON r.course_id = c.course_id
';
$resourceLoadError = false;
$totalRecords = 0;
$totalPages = 1;
$resources = [];
try {
    $countQuery = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $countQuery->execute($params);
    $totalRecords = (int) $countQuery->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRecords / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    $resourceSql = '
        SELECT
            r.resource_id,
            r.resource_title,
            r.description,
            r.resource_link,
            r.course_id,
            r.ThumbnailFile,
            c.course_title
        ' . $fromSql . $whereSql . '
        ORDER BY r.resource_id DESC
        LIMIT :limit OFFSET :offset
    ';
    $resourceQuery = $pdo->prepare($resourceSql);
    foreach ($params as $key => $value) {
        $resourceQuery->bindValue(':' . $key, $value);
    }
    $resourceQuery->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $resourceQuery->bindValue(':offset', $offset, PDO::PARAM_INT);
    $resourceQuery->execute();
    $resources = $resourceQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $resourceLoadError = true;
    $resources = [];
}
// --------------------------------------------------
// COURSE DATA: EACH HOMEPAGE SECTION LOADS ITS OWN ROWS
// --------------------------------------------------
$courseImages = [
    'Programming' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600',
    'Web Development' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600',
    'Database' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600'
];
/**
 * Load one homepage course section directly from MySQL.
 * The course_section condition keeps Popular and Beginner records separate.
 */
function loadCourseSection(
    PDO $pdo,
    string $section,
    string $searchText,
    string $categoryFilter,
    int $requestedPage,
    int $perPage,
    array $courseImages
): array {
    $conditions = ['course_section = :section'];
    $params = ['section' => $section];
    if ($searchText !== '') {
        $conditions[] = '(course_title LIKE :title_search OR description LIKE :description_search)';
        $params['title_search'] = '%' . $searchText . '%';
        $params['description_search'] = '%' . $searchText . '%';
    }
    if ($categoryFilter !== '') {
        $conditions[] = 'category = :category';
        $params['category'] = $categoryFilter;
    }
    $whereSql = ' WHERE ' . implode(' AND ', $conditions);
    // Count only records belonging to this section and matching its filters.
    $count = $pdo->prepare('SELECT COUNT(*) FROM Courses' . $whereSql);
    $count->execute($params);
    $totalRecords = (int) $count->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRecords / $perPage));
    $page = min(max(1, $requestedPage), $totalPages);
    $offset = ($page - 1) * $perPage;
    // Fetch category names for this section's own filter dropdown.
    $categoryQuery = $pdo->prepare(
        'SELECT DISTINCT category
         FROM Courses
         WHERE course_section = :section
           AND category IS NOT NULL
           AND category <> \'\'
         ORDER BY category'
    );
    $categoryQuery->execute(['section' => $section]);
    $categories = $categoryQuery->fetchAll(PDO::FETCH_COLUMN);
    // Fetch only this section's current page of courses.
    $sql = '
        SELECT course_id, course_title, description, category, level,
               duration_weeks, course_section, ThumbnailFile
        FROM Courses
        ' . $whereSql . '
        ORDER BY course_id DESC
        LIMIT :limit OFFSET :offset
    ';
    $query = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $query->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $query->bindValue(':offset', $offset, PDO::PARAM_INT);
    $query->execute();
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    $courses = [];
    foreach ($rows as $row) {
        $categoryName = (string) ($row['category'] ?? 'General');
        $thumbnail = !empty($row['ThumbnailFile'])
            ? basename((string) $row['ThumbnailFile'])
            : '';
        $image = $thumbnail !== ''
            ? 'uploads/' . rawurlencode($thumbnail)
            : ($courseImages[$categoryName]
                ?? 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600');
        $courses[] = [
            'course_id' => (int) $row['course_id'],
            'title' => (string) $row['course_title'],
            'description' => (string) ($row['description'] ?? ''),
            'image' => $image,
            'alt' => (string) $row['course_title'],
            'category' => [
                'Subject' => $categoryName,
                'Level' => (string) ($row['level'] ?? 'Beginner'),
                'Length' => (int) ($row['duration_weeks'] ?? 0) . ' weeks'
            ]
        ];
    }
    return [
        'courses' => $courses,
        'categories' => $categories,
        'total' => $totalRecords,
        'page' => $page,
        'total_pages' => $totalPages
    ];
}
$courseLoadError = false;
$databaseCourses = [];
$popularSearch = trim((string) ($_GET['course_q'] ?? ''));
$popularCategory = trim((string) ($_GET['course_category'] ?? ''));
// Keep the variable names used by the existing homepage forms.
$courseSearch = $popularSearch;
$courseCategory = $popularCategory;
$beginnerSearch = trim((string) ($_GET['beginner_q'] ?? ''));
$beginnerCategory = trim((string) ($_GET['beginner_category'] ?? ''));
$coursePerPage = 3;
$beginnerPerPage = 3;
$popularData = [
    'courses' => [], 'categories' => [], 'total' => 0, 'page' => 1, 'total_pages' => 1
];
$beginnerData = [
    'courses' => [], 'categories' => [], 'total' => 0, 'page' => 1, 'total_pages' => 1
];
try {
    // Used by the resources dropdown and the all-course overview.
    $allCourseQuery = $pdo->query(
        'SELECT course_id, course_title, description, category, level,
                duration_weeks, course_section, ThumbnailFile
         FROM Courses
         ORDER BY course_id DESC'
    );
    $databaseCourses = $allCourseQuery->fetchAll(PDO::FETCH_ASSOC);
    $popularData = loadCourseSection(
        $pdo,
        'popular',
        $popularSearch,
        $popularCategory,
        max(1, (int) ($_GET['course_page'] ?? 1)),
        $coursePerPage,
        $courseImages
    );
    $beginnerData = loadCourseSection(
        $pdo,
        'beginner',
        $beginnerSearch,
        $beginnerCategory,
        max(1, (int) ($_GET['beginner_page'] ?? 1)),
        $beginnerPerPage,
        $courseImages
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    $courseLoadError = true;
}
// Variables used by the existing homepage HTML.
$paginatedCourses = $popularData['courses'];
$courseCategories = $popularData['categories'];
$totalFilteredCourses = $popularData['total'];
$coursePage = $popularData['page'];
$courseTotalPages = $popularData['total_pages'];
$paginatedBeginnerCourses = $beginnerData['courses'];
$beginnerCategories = $beginnerData['categories'];
$totalBeginnerCourses = $beginnerData['total'];
$beginnerPage = $beginnerData['page'];
$beginnerTotalPages = $beginnerData['total_pages'];
// Keep the full-site course overview based on all courses, not only one page.
$summaryCourses = [];
foreach ($databaseCourses as $dbCourse) {
    $summaryCourses[] = [
        'title' => (string) $dbCourse['course_title'],
        'category' => [
            'Length' => (int) ($dbCourse['duration_weeks'] ?? 0) . ' weeks'
        ]
    ];
}
$courseSummaries = getCourseSummaries($summaryCourses);
$totalWeeks = getTotalWeeks($summaryCourses);
// --------------------------------------------------
// PAGINATION URL FUNCTION
// --------------------------------------------------
function buildIndexPageUrl(string $parameter, int $number, string $anchor): string
{
    $query = $_GET;
    $query[$parameter] = $number;
    return 'index.php?' . http_build_query($query) . $anchor;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tens Education</title>
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header">
    <div class="logo">🎓 Tens Education</div>
    <nav class="navbar">

    <a href="#home">Home</a>
    <a href="#courses">Courses</a>
    <a href="#resources">Resources</a>
    <a href="#media">Media</a>
    <a href="#about">About</a>

    <?php if (isset($_SESSION['user_id'])): ?>

        <span class="welcome-user">
            Welcome,
            <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
        </span>

        <a href="logout.php">Logout</a>

    <?php else: ?>

        <a href="login.php">Login</a>

        <a href="register.php">Register</a>

    <?php endif; ?>

</nav>
    <a href="#courses" class="header-btn">Start Learning</a>
</header>
<main>
    <!-- HERO SECTION -->
    <section class="hero" id="home">
        <div class="hero-content">
            <p class="subtitle">WELCOME TO EDUSPHERE</p>
            <h1>Learn Today,<br>Lead Tomorrow.</h1>
            <p>
                Discover quality learning resources, educational
                materials, tutorials and courses designed to
                help students achieve their academic goals.
            </p>
            <a href="#courses" class="primary-btn">Explore Courses →</a>
        </div>
        <figure class="hero-image">
            <img
                src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=900"
                alt="Students studying and working together"
            >
            <figcaption>Learn, collaborate and grow together.</figcaption>
        </figure>
    </section>
    <div class="page-layout">
        <div class="main-content">
            <!-- =====================================
                 POPULAR LEARNING COURSES
            ====================================== -->
            <section class="courses section" id="courses">
                <div class="section-heading">
                    <div>
                        <p class="subtitle">EXPLORE AND LEARN</p>
                        <h2>Popular Learning Courses</h2>
                    </div>
                    <a href="add-course.php?section=popular" class="course-add-btn">
                        + Add Course
                    </a>
                </div>
                <form method="get" action="index.php#courses" class="course-search-form">
                    <input
                        type="hidden"
                        name="q"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if ($courseId !== false && $courseId > 0): ?>
                        <input type="hidden" name="course" value="<?= (int) $courseId ?>">
                    <?php endif; ?>
                    <input
                        type="hidden"
                        name="beginner_q"
                        value="<?= htmlspecialchars($beginnerSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="hidden"
                        name="beginner_category"
                        value="<?= htmlspecialchars($beginnerCategory, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="search"
                        name="course_q"
                        placeholder="Search courses by title or description"
                        value="<?= htmlspecialchars($courseSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <select name="course_category">
                        <option value="">All categories</option>
                        <?php foreach ($courseCategories as $categoryOption): ?>
                            <option
                                value="<?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $courseCategory === $categoryOption ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Search Courses</button>
                    <a href="index.php#courses" class="reset-search">Reset</a>
                </form>
                <p class="course-results-count">
                    Showing <?= count($paginatedCourses) ?> of
                    <?= $totalFilteredCourses ?> matching course(s).
                    Page <?= $coursePage ?> of <?= $courseTotalPages ?>.
                </p>
                <?php if ($courseLoadError): ?>
                    <p class="course-load-message">
                        Courses could not be loaded. Please check your database connection.
                    </p>
                <?php elseif (empty($paginatedCourses)): ?>
                    <p>No courses found. Click “Add Course” to create your first course.</p>
                <?php else: ?>
                    <div class="course-grid">
                        <?php foreach ($paginatedCourses as $course): ?>
                            <article class="course-card">
                                <img
                                    src="<?= htmlspecialchars($course['image'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($course['alt'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <div class="card-content">
                                    <span class="category">
                                        <?= htmlspecialchars($course['category']['Subject'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <h3>
                                        <?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <p>
                                        <?= htmlspecialchars($course['description'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="course-meta">
                                        <strong>Level:</strong>
                                        <?= htmlspecialchars($course['category']['Level'], ENT_QUOTES, 'UTF-8') ?>
                                        |
                                        <strong>Length:</strong>
                                        <?= htmlspecialchars($course['category']['Length'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <a href="#resources">Explore Course →</a>
                                    <div class="course-management-actions">
                                        <a
                                            class="course-edit-btn"
                                            href="edit-course.php?id=<?= (int) $course['course_id'] ?>"
                                        >
                                            Edit Course
                                        </a>
                                        <a
                                            class="course-delete-btn"
                                            href="delete-course.php?id=<?= (int) $course['course_id'] ?>"
                                        >
                                            Delete Course
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!$courseLoadError && $courseTotalPages > 1): ?>
                    <nav class="resource-pagination" aria-label="Popular course pages">
                        <?php if ($coursePage > 1): ?>
                            <a href="<?= htmlspecialchars(buildIndexPageUrl('course_page', $coursePage - 1, '#courses'), ENT_QUOTES, 'UTF-8') ?>">
                                Previous
                            </a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $courseTotalPages; $i++): ?>
                            <?php if ($i === $coursePage): ?>
                                <span class="active" aria-current="page">
                                    <?= $i ?>
                                </span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars(buildIndexPageUrl('course_page', $i, '#courses'), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($coursePage < $courseTotalPages): ?>
                            <a href="<?= htmlspecialchars(buildIndexPageUrl('course_page', $coursePage + 1, '#courses'), ENT_QUOTES, 'UTF-8') ?>">
                                Next
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>
            <!-- =====================================
                 BEGINNER COURSES
            ====================================== -->
            <section class="courses section" id="beginner-courses">
                <div class="section-heading">
                    <div>
                        <p class="subtitle">START WITH THE BASICS</p>
                        <h2>Beginner Courses</h2>
                    </div>
                    <a href="add-course.php?section=beginner" class="course-add-btn">
                        + Add Course
                    </a>
                </div>
                <form method="get" action="index.php#beginner-courses" class="course-search-form">
                    <input
                        type="hidden"
                        name="course_q"
                        value="<?= htmlspecialchars($courseSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="hidden"
                        name="course_category"
                        value="<?= htmlspecialchars($courseCategory, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="hidden"
                        name="q"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if ($courseId !== false && $courseId > 0): ?>
                        <input type="hidden" name="course" value="<?= (int) $courseId ?>">
                    <?php endif; ?>
                    <input
                        type="search"
                        name="beginner_q"
                        placeholder="Search beginner courses by title or description"
                        value="<?= htmlspecialchars($beginnerSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <select name="beginner_category">
                        <option value="">All beginner categories</option>
                        <?php foreach ($beginnerCategories as $categoryOption): ?>
                            <option
                                value="<?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $beginnerCategory === $categoryOption ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Search Beginner Courses</button>
                    <a
                        href="index.php?<?= htmlspecialchars(http_build_query(array_filter([
                            'course_q' => $courseSearch,
                            'course_category' => $courseCategory,
                            'q' => $search,
                            'course' => ($courseId !== false && $courseId > 0) ? $courseId : ''
                        ], static fn($value) => $value !== '' && $value !== null)), ENT_QUOTES, 'UTF-8') ?>#beginner-courses"
                        class="reset-search"
                    >
                        Reset
                    </a>
                </form>
                <p class="course-results-count">
                    Showing <?= count($paginatedBeginnerCourses) ?> of
                    <?= $totalBeginnerCourses ?> beginner course(s).
                    Page <?= $beginnerPage ?> of <?= $beginnerTotalPages ?>.
                </p>
                <?php if ($courseLoadError): ?>
                    <p class="course-load-message">
                        Beginner courses could not be loaded.
                    </p>
                <?php elseif (empty($paginatedBeginnerCourses)): ?>
                    <p>No beginner courses match your search and category filter.</p>
                <?php else: ?>
                    <div class="course-grid">
                        <?php foreach ($paginatedBeginnerCourses as $course): ?>
                            <article class="course-card">
                                <img
                                    src="<?= htmlspecialchars($course['image'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($course['alt'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <div class="card-content">
                                    <span class="category">
                                        <?= htmlspecialchars($course['category']['Subject'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <h3>
                                        <?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <p>
                                        <?= htmlspecialchars($course['description'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="course-meta">
                                        <strong>Level:</strong>
                                        <?= htmlspecialchars($course['category']['Level'], ENT_QUOTES, 'UTF-8') ?>
                                        |
                                        <strong>Length:</strong>
                                        <?= htmlspecialchars($course['category']['Length'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <a href="#resources">Explore Course →</a>
                                    <div class="course-management-actions">
                                        <a
                                            class="course-edit-btn"
                                            href="edit-course.php?id=<?= (int) $course['course_id'] ?>"
                                        >
                                            Edit Course
                                        </a>
                                        <a
                                            class="course-delete-btn"
                                            href="delete-course.php?id=<?= (int) $course['course_id'] ?>"
                                        >
                                            Delete Course
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!$courseLoadError && $beginnerTotalPages > 1): ?>
                    <nav class="resource-pagination" aria-label="Beginner course pages">
                        <?php if ($beginnerPage > 1): ?>
                            <a href="<?= htmlspecialchars(buildIndexPageUrl('beginner_page', $beginnerPage - 1, '#beginner-courses'), ENT_QUOTES, 'UTF-8') ?>">
                                Previous
                            </a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $beginnerTotalPages; $i++): ?>
                            <?php if ($i === $beginnerPage): ?>
                                <span class="active" aria-current="page">
                                    <?= $i ?>
                                </span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars(buildIndexPageUrl('beginner_page', $i, '#beginner-courses'), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($beginnerPage < $beginnerTotalPages): ?>
                            <a href="<?= htmlspecialchars(buildIndexPageUrl('beginner_page', $beginnerPage + 1, '#beginner-courses'), ENT_QUOTES, 'UTF-8') ?>">
                                Next
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>
            <!-- =====================================
                 COURSE SUMMARIES
            ====================================== -->
            <section class="section course-overview" id="course-overview">
                <div class="section-heading">
                    <div>
                        <p class="subtitle">PLAN YOUR LEARNING</p>
                        <h2>Course at a Glance</h2>
                    </div>
                </div>
                <ul>
                    <?php foreach ($courseSummaries as $summary): ?>
                        <li>
                            <?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="total-study-time">
                    <strong>Total study time:</strong>
                    <?= htmlspecialchars(formatDuration($totalWeeks), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </section>
            <!-- =====================================
                 LEARNING RESOURCES
            ====================================== -->
            <section class="resources section" id="resources">
                <div class="section-heading">
                    <div>
                        <p class="subtitle">STUDY SMARTER</p>
                        <h2>Learning Resources</h2>
                    </div>
                    <a href="add-resources.php" class="primary-btn">
                        + Add Resource
                    </a>
                </div>
                <form method="get" action="index.php#resources" class="resource-search-form">
                    <input
                        type="hidden"
                        name="course_q"
                        value="<?= htmlspecialchars($courseSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="hidden"
                        name="course_category"
                        value="<?= htmlspecialchars($courseCategory, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="hidden"
                        name="beginner_q"
                        value="<?= htmlspecialchars($beginnerSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="hidden"
                        name="beginner_category"
                        value="<?= htmlspecialchars($beginnerCategory, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input
                        type="search"
                        name="q"
                        placeholder="Search resources"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <select name="course">
                        <option value="">All courses</option>
                        <?php foreach ($databaseCourses as $filterCourse): ?>
                            <option
                                value="<?= (int) $filterCourse['course_id'] ?>"
                                <?= (
                                    $courseId !== false &&
                                    (int) $filterCourse['course_id'] === $courseId
                                ) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($filterCourse['course_title'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Search</button>
                    <a
                        href="index.php?<?= htmlspecialchars(http_build_query(array_filter([
                            'course_q' => $courseSearch,
                            'course_category' => $courseCategory,
                            'beginner_q' => $beginnerSearch,
                            'beginner_category' => $beginnerCategory
                        ], static fn($value) => $value !== '' && $value !== null)), ENT_QUOTES, 'UTF-8') ?>#resources"
                        class="reset-search"
                    >
                        Reset
                    </a>
                </form>
                <?php if (!$resourceLoadError): ?>
                    <p class="resource-results-count">
                        Found <?= (int) $totalRecords ?> resource(s).
                        Showing <?= count($resources) ?> on this page.
                        Page <?= (int) $page ?> of <?= (int) $totalPages ?>.
                    </p>
                <?php endif; ?>
                <div class="resource-list">
                    <?php if ($resourceLoadError): ?>
                        <p>Sorry, the learning resources could not be loaded.</p>
                    <?php elseif (empty($resources)): ?>
                        <p>No learning resources found.</p>
                    <?php else: ?>
                        <?php foreach ($resources as $resource): ?>
                            <article class="resource-item">
                                <?php if (!empty($resource['ThumbnailFile'])): ?>
                                    <div class="resource-icon">
                                        <img
                                            src="<?= htmlspecialchars('uploads/' . basename($resource['ThumbnailFile']), ENT_QUOTES, 'UTF-8') ?>"
                                            alt=""
                                            class="resource-thumbnail"
                                        >
                                    </div>
                                <?php else: ?>
                                    <div class="resource-icon">📘</div>
                                <?php endif; ?>
                                <div class="resource-details">
                                    <h3>
                                        <?= htmlspecialchars($resource['resource_title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <p>
                                        <?= htmlspecialchars($resource['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p>
                                        <strong>Course:</strong>
                                        <?= htmlspecialchars($resource['course_title'] ?? 'No course assigned', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <?php if (!empty($resource['resource_link'])): ?>
                                        <a
                                            href="<?= htmlspecialchars($resource['resource_link'], ENT_QUOTES, 'UTF-8') ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Open Resource →
                                        </a>
                                    <?php endif; ?>
                                    <div class="course-management-actions">
                                        <a
                                            class="course-edit-btn"
                                            href="edit-resources.php?id=<?= (int) $resource['resource_id'] ?>"
                                        >
                                            Edit Resource
                                        </a>
                                        <a
                                            class="course-delete-btn"
                                            href="delete-resources.php?id=<?= (int) $resource['resource_id'] ?>"
                                        >
                                            Delete Resource
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (!$resourceLoadError && $totalPages > 1): ?>
                    <nav class="resource-pagination" aria-label="Learning resource pages">
                        <?php if ($page > 1): ?>
                            <a href="<?= htmlspecialchars(buildIndexPageUrl('page', $page - 1, '#resources'), ENT_QUOTES, 'UTF-8') ?>">
                                Previous
                            </a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="active" aria-current="page">
                                    <?= $i ?>
                                </span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars(buildIndexPageUrl('page', $i, '#resources'), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= htmlspecialchars(buildIndexPageUrl('page', $page + 1, '#resources'), ENT_QUOTES, 'UTF-8') ?>">
                                Next
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>
            <!-- =====================================
                 VIDEO AND AUDIO
            ====================================== -->
            <section class="media-section section" id="media">
                <p class="subtitle">MULTIMEDIA LEARNING</p>
                <h2>Learn Through Media</h2>
                <div class="media-grid">
                    <article class="media-card">
                        <h3>🎬 Educational Video Tutorial</h3>
                        <p>
                            Watch educational videos and improve your understanding
                            of technology and programming.
                        </p>
                        <video controls preload="metadata" width="100%">
                            <source src="media/educational-video.mp4" type="video/mp4">
                            Your browser does not support video.
                        </video>
                        <small>Video lesson for students.</small>
                    </article>
                    <article class="media-card">
                        <h3>🎧 Study Audio</h3>
                        <p>
                            Listen to audio while studying, revising and developing
                            your knowledge.
                        </p>
                        <audio controls preload="metadata">
                            <source src="media/study-audio.mp3" type="audio/mpeg">
                            Your browser does not support audio.
                        </audio>
                        <small>Audio learning resource for students.</small>
                    </article>
                </div>
            </section>
            <!-- =====================================
                 ABOUT SECTION
            ====================================== -->
            <section class="about section" id="about">
                <p class="subtitle">ABOUT EDUSPHERE</p>
                <h2>Education for Everyone</h2>
                <p>
                    EduSphere is a student-focused learning platform created to make
                    educational resources easier to access. Our goal is to encourage
                    independent learning, improve digital skills and support academic
                    development.
                </p>
                <ul>
                    <li>Easy access to educational resources.</li>
                    <li>Support for independent learning.</li>
                    <li>Useful multimedia learning materials.</li>
                    <li>Accessible across different devices.</li>
                </ul>
            </section>
        </div>
        <!-- =====================================
             SIDEBAR
        ====================================== -->
        <aside class="sidebar">
            <div class="sidebar-card">
                <h3>📢 Announcements</h3>
                <article>
                    <h4>New Learning Resources</h4>
                    <p>Explore new programming and web development materials.</p>
                </article>
                <article>
                    <h4>Study Reminder</h4>
                    <p>Make a daily study schedule and stay consistent.</p>
                </article>
            </div>
            <div class="sidebar-card">
                <h3>📅 Study Tips</h3>
                <ul>
                    <li>Set daily learning goals.</li>
                    <li>Take regular study breaks.</li>
                    <li>Practice what you learn.</li>
                    <li>Review your notes regularly.</li>
                </ul>
            </div>
            <div class="sidebar-card quote">
                <h3>💡 Daily Motivation</h3>
                <p>
                    "The beautiful thing about learning is that nobody can take it away from you."
                </p>
            </div>
        </aside>
    </div>
</main>
<!-- =====================================
     FOOTER
====================================== -->
<footer class="footer">
    <div class="footer-content">
        <div>
            <h2>🎓 EduSphere</h2>
            <p>Empowering students through knowledge and digital learning.</p>
        </div>
        <div>
            <h3>Quick Links</h3>
            <a href="#home">Home</a>
            <a href="#courses">Courses</a>
            <a href="#resources">Resources</a>
            <a href="#about">About Us</a>
        </div>
        <div>
            <h3>Useful Websites</h3>
            <a href="https://www.w3schools.com/">W3Schools</a>
            <a href="https://www.khanacademy.org/">Khan Academy</a>
            <a href="https://www.coursera.org/">Coursera</a>
        </div>
    </div>
    <div class="copyright">
        <p>
            © 2026 EduSphere. All Rights Reserved. |
            Student Learning Resource Platform
        </p>
    </div>
</footer>
<script>
(() => {
    const sectionPageParameters = {
        'courses': 'course_page',
        'beginner-courses': 'beginner_page',
        'resources': 'page'
    };
    const sectionIds = Object.keys(sectionPageParameters);
    const busySections = new Set();
    let lastPaginationSection = null;
    // Mark the initial history entry so browser Back can restore the sections.
    const initialState = history.state && typeof history.state === 'object'
        ? history.state
        : {};
    if (!Object.prototype.hasOwnProperty.call(initialState, 'ajaxPaginationSection')) {
        history.replaceState(
            { ...initialState, ajaxPaginationSection: null },
            '',
            window.location.href
        );
    }
    const wait = (milliseconds) =>
        new Promise(resolve => window.setTimeout(resolve, milliseconds));
    function getPageNumber(url, parameter) {
        const value = Number.parseInt(url.searchParams.get(parameter) || '1', 10);
        return Number.isFinite(value) && value > 0 ? value : 1;
    }
    async function animateSectionUpdate(currentSection, incomingSection, direction) {
        const reduceMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;
        currentSection.setAttribute('aria-busy', 'true');
        if (reduceMotion) {
            currentSection.innerHTML = incomingSection.innerHTML;
            currentSection.removeAttribute('aria-busy');
            return;
        }
        const outgoingX = direction === 'next' ? -32 : 32;
        const incomingX = direction === 'next' ? 32 : -32;
        currentSection.style.willChange = 'transform, opacity';
        currentSection.style.transition = 'transform 170ms ease, opacity 170ms ease';
        currentSection.style.transform = `translateX(${outgoingX}px)`;
        currentSection.style.opacity = '0.25';
        await wait(175);
        currentSection.innerHTML = incomingSection.innerHTML;
        currentSection.style.transition = 'none';
        currentSection.style.transform = `translateX(${incomingX}px)`;
        currentSection.style.opacity = '0.25';
        // Force the browser to apply the starting position before animating in.
        currentSection.getBoundingClientRect();
        requestAnimationFrame(() => {
            currentSection.style.transition =
                'transform 260ms cubic-bezier(0.22, 0.75, 0.25, 1), opacity 260ms ease';
            currentSection.style.transform = 'translateX(0)';
            currentSection.style.opacity = '1';
        });
        await wait(275);
        currentSection.style.transition = '';
        currentSection.style.transform = '';
        currentSection.style.opacity = '';
        currentSection.style.willChange = '';
        currentSection.removeAttribute('aria-busy');
    }
    async function loadSectionContent(url, idsToUpdate, historyState = null) {
        const destination = new URL(url, window.location.href);
        if (destination.origin !== window.location.origin) {
            throw new Error('Pagination URL must stay on this website.');
        }
        const response = await fetch(destination.href, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        if (!response.ok) {
            throw new Error(`The page request failed (${response.status}).`);
        }
        const html = await response.text();
        const parsedDocument = new DOMParser().parseFromString(html, 'text/html');
        const currentUrl = new URL(window.location.href);
        // Replace only the section whose pagination link was clicked.
        for (const sectionId of idsToUpdate) {
            const currentSection = document.getElementById(sectionId);
            const incomingSection = parsedDocument.getElementById(sectionId);
            if (!currentSection || !incomingSection) {
                throw new Error(`Could not find the ${sectionId} section in the response.`);
            }
            const parameter = sectionPageParameters[sectionId];
            const oldPage = getPageNumber(currentUrl, parameter);
            const newPage = getPageNumber(destination, parameter);
            const direction = newPage >= oldPage ? 'next' : 'previous';
            await animateSectionUpdate(currentSection, incomingSection, direction);
        }
        if (historyState !== null) {
            history.pushState(
                { ajaxPaginationSection: historyState },
                '',
                destination.pathname + destination.search + destination.hash
            );
            lastPaginationSection = historyState;
        }
    }
    // Intercept pagination links for Popular, Beginner and Learning Resources.
    document.addEventListener('click', async (event) => {
        const link = event.target.closest('nav.resource-pagination a[href]');
        if (!link) return;
        const section = link.closest('section[id]');
        if (!section || !sectionPageParameters[section.id]) return;
        event.preventDefault();
        if (busySections.has(section.id)) return;
        busySections.add(section.id);
        try {
            await loadSectionContent(link.href, [section.id], section.id);
        } catch (error) {
            console.error('AJAX pagination failed:', error);
            // Keep pagination usable if JavaScript/fetch fails: use normal navigation.
            window.location.assign(link.href);
        } finally {
            busySections.delete(section.id);
        }
    });
    // Restore the correct section contents when the user presses Back or Forward.
    window.addEventListener('popstate', async (event) => {
        const sectionToRestore =
            (event.state && sectionPageParameters[event.state.ajaxPaginationSection])
                ? event.state.ajaxPaginationSection
                : lastPaginationSection;
        if (!sectionToRestore) return;
        if (sectionIds.some(id => busySections.has(id))) return;
        sectionIds.forEach(id => busySections.add(id));
        try {
            // Refresh all three sections so their pages match the restored URL.
            await loadSectionContent(window.location.href, sectionIds, null);
            lastPaginationSection = sectionToRestore;
        } catch (error) {
            console.error('Could not restore pagination history:', error);
            window.location.reload();
        } finally {
            sectionIds.forEach(id => busySections.delete(id));
        }
    });
})();
</script>
</body>
</html>
