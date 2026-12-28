@extends('layout')
@section('title', 'Home')
@section('content')
<!-- =====================================
     HERO SECTION
====================================== -->
<section class="hero" id="home">
    <div class="hero-content">
        <p class="subtitle">WELCOME TO EDUSPHERE</p>
        <h1>Learn Today,<br>Lead Tomorrow.</h1>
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
            alt="Students studying and working together"
        >
        <figcaption>
            Learn, collaborate and grow together.
        </figcaption>
    </figure>
</section>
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
        <input type="hidden" name="q" value="{{ $search }}">
        @if ($courseId !== false && $courseId > 0)
            <input type="hidden" name="course" value="{{ $courseId }}">
        @endif
        <input type="hidden" name="beginner_q" value="{{ $beginnerSearch }}">
        <input type="hidden" name="beginner_category" value="{{ $beginnerCategory }}">
        <input
            type="search"
            name="course_q"
            placeholder="Search courses by title or description"
            value="{{ $courseSearch }}"
        >
        <select name="course_category">
            <option value="">All categories</option>
            @foreach ($courseCategories as $categoryOption)
                <option
                    value="{{ $categoryOption }}"
                    {{ $courseCategory === $categoryOption ? 'selected' : '' }}
                >
                    {{ $categoryOption }}
                </option>
            @endforeach
        </select>
        <button type="submit">Search Courses</button>
        <a href="index.php#courses" class="reset-search">Reset</a>
    </form>
    <p class="course-results-count">
        Showing {{ count($paginatedCourses) }} of
        {{ $totalFilteredCourses }} matching course(s).
        Page {{ $coursePage }} of {{ $courseTotalPages }}.
    </p>
    @if ($courseLoadError)
        <p class="course-load-message">
            Courses could not be loaded. Please check your database connection.
        </p>
    @else
        <div class="course-grid">
            @forelse ($paginatedCourses as $course)
                <article class="course-card">
                    <img
                        src="{{ $course['image'] }}"
                        alt="{{ $course['alt'] }}"
                    >
                    <div class="card-content">
                        <span class="category">
                            {{ $course['category']['Subject'] }}
                        </span>
                        <h3>{{ $course['title'] }}</h3>
                        <p>{{ $course['description'] }}</p>
                        <p class="course-meta">
                            <strong>Level:</strong>
                            {{ $course['category']['Level'] }}
                            |
                            <strong>Length:</strong>
                            {{ $course['category']['Length'] }}
                        </p>
                        <a href="#resources">Explore Course →</a>
                        <div class="course-management-actions">
                            <a
                                class="course-edit-btn"
                                href="edit-course.php?id={{ $course['course_id'] }}"
                            >
                                Edit Course
                            </a>
                            <a
                                class="course-delete-btn"
                                href="delete-course.php?id={{ $course['course_id'] }}"
                            >
                                Delete Course
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <p>No courses found. Click “Add Course” to create your first course.</p>
            @endforelse
        </div>
    @endif
    @if (!$courseLoadError && $courseTotalPages > 1)
        <nav class="resource-pagination" aria-label="Popular course pages">
            @if ($coursePage > 1)
                <a href="{{ buildIndexPageUrl('course_page', $coursePage - 1, '#courses') }}">
                    Previous
                </a>
            @endif
            @for ($i = 1; $i <= $courseTotalPages; $i++)
                @if ($i === $coursePage)
                    <span class="active" aria-current="page">
                        {{ $i }}
                    </span>
                @else
                    <a href="{{ buildIndexPageUrl('course_page', $i, '#courses') }}">
                        {{ $i }}
                    </a>
                @endif
            @endfor
            @if ($coursePage < $courseTotalPages)
                <a href="{{ buildIndexPageUrl('course_page', $coursePage + 1, '#courses') }}">
                    Next
                </a>
            @endif
        </nav>
    @endif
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
        <input type="hidden" name="course_q" value="{{ $courseSearch }}">
        <input type="hidden" name="course_category" value="{{ $courseCategory }}">
        <input type="hidden" name="q" value="{{ $search }}">
        @if ($courseId !== false && $courseId > 0)
            <input type="hidden" name="course" value="{{ $courseId }}">
        @endif
        <input
            type="search"
            name="beginner_q"
            placeholder="Search beginner courses by title or description"
            value="{{ $beginnerSearch }}"
        >
        <select name="beginner_category">
            <option value="">All beginner categories</option>
            @foreach ($beginnerCategories as $categoryOption)
                <option
                    value="{{ $categoryOption }}"
                    {{ $beginnerCategory === $categoryOption ? 'selected' : '' }}
                >
                    {{ $categoryOption }}
                </option>
            @endforeach
        </select>
        <button type="submit">Search Beginner Courses</button>
        <a
            href="index.php?{{ http_build_query(array_filter([
                'course_q' => $courseSearch,
                'course_category' => $courseCategory,
                'q' => $search,
                'course' => ($courseId !== false && $courseId > 0) ? $courseId : ''
            ], static fn($value) => $value !== '' && $value !== null)) }}#beginner-courses"
            class="reset-search"
        >
            Reset
        </a>
    </form>
    <p class="course-results-count">
        Showing {{ count($paginatedBeginnerCourses) }} of
        {{ $totalBeginnerCourses }} beginner course(s).
        Page {{ $beginnerPage }} of {{ $beginnerTotalPages }}.
    </p>
    @if ($courseLoadError)
        <p class="course-load-message">
            Beginner courses could not be loaded.
        </p>
    @else
        <div class="course-grid">
            @forelse ($paginatedBeginnerCourses as $course)
                <article class="course-card">
                    <img
                        src="{{ $course['image'] }}"
                        alt="{{ $course['alt'] }}"
                    >
                    <div class="card-content">
                        <span class="category">
                            {{ $course['category']['Subject'] }}
                        </span>
                        <h3>{{ $course['title'] }}</h3>
                        <p>{{ $course['description'] }}</p>
                        <p class="course-meta">
                            <strong>Level:</strong>
                            {{ $course['category']['Level'] }}
                            |
                            <strong>Length:</strong>
                            {{ $course['category']['Length'] }}
                        </p>
                        <a href="#resources">Explore Course →</a>
                        <div class="course-management-actions">
                            <a
                                class="course-edit-btn"
                                href="edit-course.php?id={{ $course['course_id'] }}"
                            >
                                Edit Course
                            </a>
                            <a
                                class="course-delete-btn"
                                href="delete-course.php?id={{ $course['course_id'] }}"
                            >
                                Delete Course
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <p>No beginner courses match your search and category filter.</p>
            @endforelse
        </div>
    @endif
    @if (!$courseLoadError && $beginnerTotalPages > 1)
        <nav class="resource-pagination" aria-label="Beginner course pages">
            @if ($beginnerPage > 1)
                <a href="{{ buildIndexPageUrl('beginner_page', $beginnerPage - 1, '#beginner-courses') }}">
                    Previous
                </a>
            @endif
            @for ($i = 1; $i <= $beginnerTotalPages; $i++)
                @if ($i === $beginnerPage)
                    <span class="active" aria-current="page">
                        {{ $i }}
                    </span>
                @else
                    <a href="{{ buildIndexPageUrl('beginner_page', $i, '#beginner-courses') }}">
                        {{ $i }}
                    </a>
                @endif
            @endfor
            @if ($beginnerPage < $beginnerTotalPages)
                <a href="{{ buildIndexPageUrl('beginner_page', $beginnerPage + 1, '#beginner-courses') }}">
                    Next
                </a>
            @endif
        </nav>
    @endif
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
        @foreach ($courseSummaries as $summary)
            <li>{{ $summary }}</li>
        @endforeach
    </ul>
    <p class="total-study-time">
        <strong>Total study time:</strong>
        {{ formatDuration($totalWeeks) }}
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
        <input type="hidden" name="course_q" value="{{ $courseSearch }}">
        <input type="hidden" name="course_category" value="{{ $courseCategory }}">
        <input type="hidden" name="beginner_q" value="{{ $beginnerSearch }}">
        <input type="hidden" name="beginner_category" value="{{ $beginnerCategory }}">
        <input
            type="search"
            name="q"
            placeholder="Search resources"
            value="{{ $search }}"
        >
        <select name="course">
            <option value="">All courses</option>
            @foreach ($databaseCourses as $filterCourse)
                <option
                    value="{{ $filterCourse['course_id'] }}"
                    {{ ($courseId !== false && (int) $filterCourse['course_id'] === $courseId) ? 'selected' : '' }}
                >
                    {{ $filterCourse['course_title'] }}
                </option>
            @endforeach
        </select>
        <button type="submit">Search</button>
        <a
            href="index.php?{{ http_build_query(array_filter([
                'course_q' => $courseSearch,
                'course_category' => $courseCategory,
                'beginner_q' => $beginnerSearch,
                'beginner_category' => $beginnerCategory
            ], static fn($value) => $value !== '' && $value !== null)) }}#resources"
            class="reset-search"
        >
            Reset
        </a>
    </form>
    @if (!$resourceLoadError)
        <p class="resource-results-count">
            Found {{ $totalRecords }} resource(s).
            Showing {{ count($resources) }} on this page.
            Page {{ $page }} of {{ $totalPages }}.
        </p>
    @endif
    <div class="resource-list">
        @if ($resourceLoadError)
            <p>Sorry, the learning resources could not be loaded.</p>
        @else
            @forelse ($resources as $resource)
                @include('partials.resource-card', ['resource' => $resource])
            @empty
                <p>No learning resources found.</p>
            @endforelse
        @endif
    </div>
    @if (!$resourceLoadError && $totalPages > 1)
        <nav class="resource-pagination" aria-label="Learning resource pages">
            @if ($page > 1)
                <a href="{{ buildIndexPageUrl('page', $page - 1, '#resources') }}">
                    Previous
                </a>
            @endif
            @for ($i = 1; $i <= $totalPages; $i++)
                @if ($i === $page)
                    <span class="active" aria-current="page">
                        {{ $i }}
                    </span>
                @else
                    <a href="{{ buildIndexPageUrl('page', $i, '#resources') }}">
                        {{ $i }}
                    </a>
                @endif
            @endfor
            @if ($page < $totalPages)
                <a href="{{ buildIndexPageUrl('page', $page + 1, '#resources') }}">
                    Next
                </a>
            @endif
        </nav>
    @endif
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
                <source
                    src="media/educational-video.mp4"
                    type="video/mp4"
                >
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
                <source
                    src="media/study-audio.mp3"
                    type="audio/mpeg"
                >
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
<script>
document.addEventListener('click', async function (event) {
    const link = event.target.closest(
        '.resource-pagination a'
    );
    if (!link) {
        return;
    }
    // Only handle links from this website.
    const targetUrl = new URL(link.href, window.location.href);
    if (targetUrl.origin !== window.location.origin) {
        return;
    }
    event.preventDefault();
    const currentSection = link.closest('section');
    if (!currentSection || !currentSection.id) {
        window.location.href = link.href;
        return;
    }
    const sectionId = currentSection.id;
    const direction = link.textContent.trim() === 'Previous'
        ? 'previous'
        : 'next';
    currentSection.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(targetUrl.href, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        if (!response.ok) {
            throw new Error('Could not load the requested page.');
        }
        const html = await response.text();
        const parser = new DOMParser();
        const newDocument = parser.parseFromString(
            html,
            'text/html'
        );
        const newSection = newDocument.getElementById(sectionId);
        if (!newSection) {
            throw new Error('Pagination section not found.');
        }
        // Add the horizontal animation.
        newSection.classList.add(
            'resource-pagination-section',
            direction === 'next'
                ? 'pagination-enter-next'
                : 'pagination-enter-previous'
        );
        // Replace only the selected section.
        currentSection.replaceWith(newSection);
        // Update the browser URL without refreshing.
        window.history.pushState(
            { section: sectionId },
            '',
            targetUrl.href
        );
        // Remove animation classes after completion.
        setTimeout(function () {
            newSection.classList.remove(
                'pagination-enter-next',
                'pagination-enter-previous'
            );
        }, 500);
    } catch (error) {
        console.error('Pagination error:', error);
        // Fallback if AJAX fails.
        window.location.href = targetUrl.href;
    }
});
// Support browser Back and Forward buttons.
window.addEventListener('popstate', async function () {
    try {
        const response = await fetch(window.location.href);
        if (!response.ok) {
            throw new Error('Could not restore page.');
        }
        const html = await response.text();
        const parser = new DOMParser();
        const newDocument = parser.parseFromString(
            html,
            'text/html'
        );
        const sectionIds = [
            'courses',
            'beginner-courses',
            'resources'
        ];
        sectionIds.forEach(function (id) {
            const oldSection = document.getElementById(id);
            const newSection = newDocument.getElementById(id);
            if (oldSection && newSection) {
                oldSection.replaceWith(newSection);
            }
        });
    } catch (error) {
        console.error('Could not restore pagination:', error);
        window.location.reload();
    }
});
</script>
@endsection