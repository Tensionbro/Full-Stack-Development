<article class="resource-item">
    @if (!empty($resource['ThumbnailFile']))
        <div class="resource-icon">
            <img
                src="{{ 'uploads/' . basename($resource['ThumbnailFile']) }}"
                alt=""
                class="resource-thumbnail"
            >
        </div>
    @else
        <div class="resource-icon">📘</div>
    @endif
    <div class="resource-details">
        <h3>{{ $resource['resource_title'] }}</h3>
        <p>{{ $resource['description'] ?? '' }}</p>
        <p>
            <strong>Course:</strong>
            {{ $resource['course_title'] ?? 'No course assigned' }}
        </p>
        @if (!empty($resource['resource_link']))
            <a
                href="{{ $resource['resource_link'] }}"
                target="_blank"
                rel="noopener noreferrer"
            >
                Open Resource →
            </a>
        @endif
        <div class="course-management-actions">
            <a
                class="course-edit-btn"
                href="edit-resources.php?id={{ $resource['resource_id'] }}"
            >
                Edit Resource
            </a>
            <a
                class="course-delete-btn"
                href="delete-resources.php?id={{ $resource['resource_id'] }}"
            >
                Delete Resource
            </a>
        </div>
    </div>
</article>
