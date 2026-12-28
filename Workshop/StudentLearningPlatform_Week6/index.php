<?php
// --------------------------------------------------
// REQUIRED FILES
// --------------------------------------------------
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/blade.php';
// --------------------------------------------------
// LEARNING RESOURCES: SEARCH, FILTER AND PAGINATION
// --------------------------------------------------
$search = trim((string) ($_GET['q'] ?? ''));
$courseId = filter_var(
    $_GET['course'] ?? '',
    FILTER_VALIDATE_INT
);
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
$whereSql = $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';
$fromSql = '
    FROM Resources AS r
    LEFT JOIN Courses AS c ON r.course_id = c.course_id
';
$resourceLoadError = false;
$totalRecords = 0;
$totalPages = 1;
$resources = [];
try {
    $countQuery = $pdo->prepare(
        'SELECT COUNT(*)' . $fromSql . $whereSql
    );
    $countQuery->execute($params);
    $totalRecords = (int) $countQuery->fetchColumn();
    $totalPages = max(
        1,
        (int) ceil($totalRecords / $perPage)
    );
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
    $resourceQuery->bindValue(
        ':limit',
        $perPage,
        PDO::PARAM_INT
    );
    $resourceQuery->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );
    $resourceQuery->execute();
    $resources = $resourceQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $resourceLoadError = true;
    $resources = [];
}
// --------------------------------------------------
// COURSE DATA: IMAGE MAPPING
// --------------------------------------------------
$courseImages = [
    'Programming' =>
        'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600',
    'Web Development' =>
        'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600',
    'Database' =>
        'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600'
];
// --------------------------------------------------
// FUNCTION: LOAD COURSE SECTION
// --------------------------------------------------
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
    $params = [
        'section' => $section
    ];
    if ($searchText !== '') {
        $conditions[] = '
            (course_title LIKE :title_search
            OR description LIKE :description_search)
        ';
        $params['title_search'] = '%' . $searchText . '%';
        $params['description_search'] = '%' . $searchText . '%';
    }
    if ($categoryFilter !== '') {
        $conditions[] = 'category = :category';
        $params['category'] = $categoryFilter;
    }
    $whereSql = ' WHERE ' . implode(' AND ', $conditions);
    // Count matching records
    $count = $pdo->prepare(
        'SELECT COUNT(*) FROM Courses' . $whereSql
    );
    $count->execute($params);
    $totalRecords = (int) $count->fetchColumn();
    $totalPages = max(
        1,
        (int) ceil($totalRecords / $perPage)
    );
    $page = min(
        max(1, $requestedPage),
        $totalPages
    );
    $offset = ($page - 1) * $perPage;
    // Fetch category names
    $categoryQuery = $pdo->prepare(
        'SELECT DISTINCT category
         FROM Courses
         WHERE course_section = :section
           AND category IS NOT NULL
           AND category <> \'\'
         ORDER BY category'
    );
    $categoryQuery->execute([
        'section' => $section
    ]);
    $categories = $categoryQuery->fetchAll(PDO::FETCH_COLUMN);
    // Fetch current page of courses
    $sql = '
        SELECT
            course_id,
            course_title,
            description,
            category,
            level,
            duration_weeks,
            course_section,
            ThumbnailFile
        FROM Courses
        ' . $whereSql . '
        ORDER BY course_id DESC
        LIMIT :limit OFFSET :offset
    ';
    $query = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $query->bindValue(
            ':' . $key,
            $value,
            PDO::PARAM_STR
        );
    }
    $query->bindValue(
        ':limit',
        $perPage,
        PDO::PARAM_INT
    );
    $query->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );
    $query->execute();
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    // Prepare course data for Blade
    $courses = [];
    foreach ($rows as $row) {
        $categoryName = (string) (
            $row['category'] ?? 'General'
        );
        $thumbnail = !empty($row['ThumbnailFile'])
            ? basename((string) $row['ThumbnailFile'])
            : '';
        $image = $thumbnail !== ''
            ? 'uploads/' . rawurlencode($thumbnail)
            : (
                $courseImages[$categoryName]
                ?? 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600'
            );
        $courses[] = [
            'course_id' => (int) $row['course_id'],
            'title' => (string) $row['course_title'],
            'description' => (string) (
                $row['description'] ?? ''
            ),
            'image' => $image,
            'alt' => (string) $row['course_title'],
            'category' => [
                'Subject' => $categoryName,
                'Level' => (string) (
                    $row['level'] ?? 'Beginner'
                ),
                'Length' => (int) (
                    $row['duration_weeks'] ?? 0
                ) . ' weeks'
            ]
        ];
    }
    // Return all section data
    return [
        'courses' => $courses,
        'categories' => $categories,
        'total' => $totalRecords,
        'page' => $page,
        'total_pages' => $totalPages
    ];
}
// --------------------------------------------------
// COURSE FILTERS AND PAGINATION SETTINGS
// --------------------------------------------------
$courseLoadError = false;
$databaseCourses = [];
$popularSearch = trim(
    (string) ($_GET['course_q'] ?? '')
);
$popularCategory = trim(
    (string) ($_GET['course_category'] ?? '')
);
// Keep existing homepage form variable names
$courseSearch = $popularSearch;
$courseCategory = $popularCategory;
$beginnerSearch = trim(
    (string) ($_GET['beginner_q'] ?? '')
);
$beginnerCategory = trim(
    (string) ($_GET['beginner_category'] ?? '')
);
$coursePerPage = 3;
$beginnerPerPage = 3;
// Default popular course data
$popularData = [
    'courses' => [],
    'categories' => [],
    'total' => 0,
    'page' => 1,
    'total_pages' => 1
];
// Default beginner course data
$beginnerData = [
    'courses' => [],
    'categories' => [],
    'total' => 0,
    'page' => 1,
    'total_pages' => 1
];
// --------------------------------------------------
// LOAD COURSES FROM DATABASE
// --------------------------------------------------
try {
    // Load all courses for resource dropdown and overview
    $allCourseQuery = $pdo->query(
        'SELECT
            course_id,
            course_title,
            description,
            category,
            level,
            duration_weeks,
            course_section,
            ThumbnailFile
         FROM Courses
         ORDER BY course_id DESC'
    );
    $databaseCourses = $allCourseQuery->fetchAll(
        PDO::FETCH_ASSOC
    );
    // Load Popular courses
    $popularData = loadCourseSection(
        $pdo,
        'popular',
        $popularSearch,
        $popularCategory,
        max(1, (int) ($_GET['course_page'] ?? 1)),
        $coursePerPage,
        $courseImages
    );
    // Load Beginner courses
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
// --------------------------------------------------
// VARIABLES USED BY HOMEPAGE
// --------------------------------------------------
// Popular courses
$paginatedCourses = $popularData['courses'];
$courseCategories = $popularData['categories'];
$totalFilteredCourses = $popularData['total'];
$coursePage = $popularData['page'];
$courseTotalPages = $popularData['total_pages'];
// Beginner courses
$paginatedBeginnerCourses = $beginnerData['courses'];
$beginnerCategories = $beginnerData['categories'];
$totalBeginnerCourses = $beginnerData['total'];
$beginnerPage = $beginnerData['page'];
$beginnerTotalPages = $beginnerData['total_pages'];
// --------------------------------------------------
// COURSE OVERVIEW SUMMARY
// --------------------------------------------------
$summaryCourses = [];
foreach ($databaseCourses as $dbCourse) {
    $summaryCourses[] = [
        'title' => (string) $dbCourse['course_title'],
        'category' => [
            'Length' => (int) (
                $dbCourse['duration_weeks'] ?? 0
            ) . ' weeks'
        ]
    ];
}
$courseSummaries = getCourseSummaries($summaryCourses);
$totalWeeks = getTotalWeeks($summaryCourses);
// --------------------------------------------------
// PAGINATION URL FUNCTION
// --------------------------------------------------
function buildIndexPageUrl(
    string $parameter,
    int $number,
    string $anchor
): string {
    $query = $_GET;
    $query[$parameter] = $number;
    return 'index.php?' . http_build_query($query) . $anchor;
}
// --------------------------------------------------
// DISPLAY HOMEPAGE USING BLADEONE
// --------------------------------------------------
echo $blade->run('home', [
    // Learning resources
    'search' => $search,
    'courseId' => $courseId,
    'page' => $page,
    'perPage' => $perPage,
    'resourceLoadError' => $resourceLoadError,
    'totalRecords' => $totalRecords,
    'totalPages' => $totalPages,
    'resources' => $resources,
    // Course loading
    'courseLoadError' => $courseLoadError,
    'databaseCourses' => $databaseCourses,
    // Course search and filters
    'courseSearch' => $courseSearch,
    'courseCategory' => $courseCategory,
    'beginnerSearch' => $beginnerSearch,
    'beginnerCategory' => $beginnerCategory,
    // Popular courses
    'paginatedCourses' => $paginatedCourses,
    'courseCategories' => $courseCategories,
    'totalFilteredCourses' => $totalFilteredCourses,
    'coursePage' => $coursePage,
    'courseTotalPages' => $courseTotalPages,
    // Beginner courses
    'paginatedBeginnerCourses' => $paginatedBeginnerCourses,
    'beginnerCategories' => $beginnerCategories,
    'totalBeginnerCourses' => $totalBeginnerCourses,
    'beginnerPage' => $beginnerPage,
    'beginnerTotalPages' => $beginnerTotalPages,
    // Course overview
    'courseSummaries' => $courseSummaries,
    'totalWeeks' => $totalWeeks
]);