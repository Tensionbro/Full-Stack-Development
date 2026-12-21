<?php
require_once 'functions.php';
require __DIR__ . '/connect.php';
$featuredCourses = [
    [
        "title" => "Introduction to Programming",
        "description" => "Learn programming fundamentals, problem solving and coding concepts.",
        "image" => "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600",
        "alt" => "Computer programming workspace",
        "category" => [
            "Subject" => "Programming",
            "Level" => "Beginner",
            "Length" => "6 weeks"
        ]
    ],
    [
        "title" => "HTML and CSS Fundamentals",
        "description" => "Understand website structures, layouts and responsive web design.",
        "image" => "https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600",
        "alt" => "Web development on a laptop",
        "category" => [
            "Subject" => "Web Development",
            "Level" => "Beginner",
            "Length" => "5 weeks"
        ]
    ],
    [
        "title" => "Database Management",
        "description" => "Explore databases, SQL queries and data management concepts.",
        "image" => "https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600",
        "alt" => "Data analytics and charts",
        "category" => [
            "Subject" => "Database",
            "Level" => "Intermediate",
            "Length" => "4 weeks"
        ]
    ],
    [
        "title" => "Python Programming",
        "description" => "Build your programming skills and create applications with Python.",
        "image" => "https://images.unsplash.com/photo-1526379095098-d400fd0bf935?w=600",
        "alt" => "Python programming code on a computer screen",
        "category" => [
            "Subject" => "Programming",
            "Level" => "Beginner",
            "Length" => "4 weeks"
        ]
    ]
];
// KEEP YOUR EXISTING FUNCTIONS
$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
$courseSummaries = getCourseSummaries($featuredCourses);
$totalWeeks = getTotalWeeks($featuredCourses);
// READ RESOURCES FROM DATABASE
$stmt = $pdo->prepare(
    'SELECT
        resource_id,
        resource_title,
        description,
        resource_link,
        course_id,
        ThumbnailFile
     FROM Resources
     ORDER BY resource_id DESC'
);
$stmt->execute();
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tens Education</title>
    <!-- Website Favicon -->
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="logo">
            🎓 Tens Education
        </div>
        <nav class="navbar">
            <a href="#home">Home</a>
            <a href="#courses">Courses</a>
            <a href="#resources">Resources</a>
            <a href="#media">Media</a>
            <a href="#about">About</a>
        </nav>
        <a href="#courses" class="header-btn">Start Learning</a>
    </header>
    <!-- HERO SECTION -->
    <main>
        <section class="hero" id="home">
            <div class="hero-content">
                <p class="subtitle">WELCOME TO EDUSPHERE</p>
                <h1>
                    Learn Today,<br>
                    Lead Tomorrow.
                </h1>
                <p>
                    Discover quality learning resources, educational
                    materials, tutorials and courses designed to
                    help students achieve their academic goals.
                </p>
                <a href="#courses" class="primary-btn">
                    Explore Courses →
                </a>
            </div>
            <figure class="hero-image">
                <img
                    src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=900"
                    alt="Students studying and working together">
                <figcaption>
                    Learn, collaborate and grow together.
                </figcaption>
            </figure>
        </section>
        <!-- MAIN CONTENT AND SIDEBAR -->
        <div class="page-layout">
            <div class="main-content">
                <!-- COURSES SECTION -->
                <section class="courses section" id="courses">
                    <div class="section-heading">
                        <div>
                            <p class="subtitle">EXPLORE AND LEARN</p>
                            <h2>Popular Learning Courses</h2>
                        </div>
                        <a href="#resources">View All Resources →</a>
                    </div>
                    <div class="course-grid">
                        <?php foreach ($featuredCourses as $course): ?>
                            <article class="course-card">
                                <img
                                    src="<?= htmlspecialchars($course["image"]) ?>"
                                    alt="<?= htmlspecialchars($course["alt"]) ?>">
                                <div class="card-content">
                                    <span class="category">
                                        <?= htmlspecialchars($course["category"]["Subject"]) ?>
                                    </span>
                                    <h3><?= htmlspecialchars($course["title"]) ?></h3>
                                    <p><?= htmlspecialchars($course["description"]) ?></p>
                                    <p class="course-meta">
                                        <strong>Level:</strong>
                                        <?= htmlspecialchars($course["category"]["Level"]) ?>
                                        |
                                        <strong>Length:</strong>
                                        <?= htmlspecialchars($course["category"]["Length"]) ?>
                                    </p>
                                    <a href="#resources">Explore Course →</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
                <!-- BEGINNER COURSES: array_filter() -->
                <section class="courses section" id="beginner-courses">
                    <div class="section-heading">
                        <div>
                            <p class="subtitle">START WITH THE BASICS</p>
                            <h2>Beginner Courses</h2>
                        </div>
                    </div>
                    <div class="course-grid">
                        <?php foreach ($beginnerCourses as $course): ?>
                            <article class="course-card">
                                <img
                                    src="<?= htmlspecialchars($course["image"]) ?>"
                                    alt="<?= htmlspecialchars($course["alt"]) ?>">
                                <div class="card-content">
                                    <span class="category">
                                        <?= htmlspecialchars($course["category"]["Subject"]) ?>
                                    </span>
                                    <h3><?= htmlspecialchars($course["title"]) ?></h3>
                                    <p><?= htmlspecialchars($course["description"]) ?></p>
                                    <p class="course-meta">
                                        <strong>Level:</strong>
                                        <?= htmlspecialchars($course["category"]["Level"]) ?>
                                        |
                                        <strong>Length:</strong>
                                        <?= htmlspecialchars($course["category"]["Length"]) ?>
                                    </p>
                                    <a href="#resources">Explore Course →</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
                <!-- COURSE SUMMARIES: array_map() -->
                <section class="section course-overview" id="course-overview">
                    <div class="section-heading">
                        <div>
                            <p class="subtitle">PLAN YOUR LEARNING</p>
                            <h2>Course at a Glance</h2>
                        </div>
                    </div>
                    <ul>
                        <?php foreach ($courseSummaries as $summary): ?>
                            <li><?= htmlspecialchars($summary) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <!-- TOTAL STUDY TIME: array_reduce() -->
                    <p class="total-study-time">
                        <strong>Total study time:</strong>
                        <?= htmlspecialchars(formatDuration($totalWeeks)) ?>
                    </p>
                </section>
                <!-- RESOURCES SECTION: READ FROM MYSQL DATABASE -->
                <section class="resources section" id="resources">
                    <div class="section-heading">
                        <div>
                            <p class="subtitle">STUDY SMARTER</p>
                            <h2>Learning Resources</h2>
                        </div>
                    </div>
                    <div class="resource-list">
                        <?php if (empty($resources)): ?>
                            <p>No learning resources available yet.</p>
                        <?php else: ?>
                            <?php foreach ($resources as $resource): ?>
                                <article class="resource-item">
                                    <div class="resource-icon">📘</div>
                                    <div>
                                        <h3>
                                            <?= htmlspecialchars($resource['resource_title'] ?? '') ?>
                                        </h3>
                                        <p>
                                            <?= htmlspecialchars($resource['description'] ?? '') ?>
                                        </p>
                                        <?php if (!empty($resource['resource_link'])): ?>
                                            <a
                                                href="<?= htmlspecialchars($resource['resource_link']) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer">
                                                Explore Resource →
                                            </a>
                                        <?php endif; ?>
                                        <a href="edit_resource.php?id=<?= (int)$resource['resource_id'] ?>">
                                            Edit Resource
                                        </a>
                                        <!-- DELETE RESOURCE: opens a confirmation page; deletion happens only by POST -->
                                        <a href="delete.php?id=<?= (int)$resource['resource_id'] ?>">
                                            Delete Resource
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
<!-- VIDEO AND AUDIO SECTION -->
<section class="media-section section" id="media">
    <p class="subtitle">MULTIMEDIA LEARNING</p>
    <h2>Learn Through Media</h2>
    <div class="media-grid">
        <!-- EDUCATIONAL VIDEO -->
        <article class="media-card">
            <h3>🎬 Educational Video Tutorial</h3>
            <p>
                Watch educational videos and improve
                your understanding of technology and programming.
            </p>
            <video controls preload="metadata" width="100%">
                <source
                    src="media/educational-video.mp4"
                    type="video/mp4">
                Your browser does not support video.
            </video>
            <small>Video lesson for students.</small>
        </article>
        <!-- EDUCATIONAL AUDIO -->
        <article class="media-card">
            <h3>🎧 Study Audio</h3>
            <p>
                Listen to audio while studying,
                revising and developing your knowledge.
            </p>
            <audio controls preload="metadata">
                <source
                    src="media/study-audio.mp3"
                    type="audio/mpeg">
                Your browser does not support audio.
            </audio>
            <small>Audio learning resource for students.</small>
        </article>
    </div>
</section>
               
                <!-- ABOUT SECTION -->
                <section class="about section" id="about">
                    <p class="subtitle">ABOUT EDUSPHERE</p>
                    <h2>Education for Everyone</h2>
                    <p>
                        Tens Education is a student-focused learning
                        platform created to make educational
                        resources easier to access.
                        Our goal is to encourage independent
                        learning, improve digital skills and
                        support academic development.
                    </p>
                    <ul>
                        <li>Easy access to educational resources.</li>
                        <li>Support for independent learning.</li>
                        <li>Useful multimedia learning materials.</li>
                        <li>Accessible across different devices.</li>
                    </ul>
                </section>
            </div>
            <!-- SIDEBAR -->
            <aside class="sidebar">
                <div class="sidebar-card">
                    <h3>📢 Announcements</h3>
                    <article>
                        <h4>New Learning Resources</h4>
                        <p>
                            Explore new programming and
                            web development materials.
                        </p>
                    </article>
                    <article>
                        <h4>Study Reminder</h4>
                        <p>
                            Make a daily study schedule
                            and stay consistent.
                        </p>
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
                        "The beautiful thing about learning
                        is that nobody can take it away from you."
                    </p>
                </div>
            </aside>
        </div>
    </main>
    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-content">
            <div>
                <h2>🎓 EduSphere</h2>
                <p>
                    Empowering students through knowledge
                    and digital learning.
                </p>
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
                © 2026 EduSphere. All Rights Reserved.
                | Student Learning Resource Platform
            </p>
        </div>
    </footer>
</body>
</html>
