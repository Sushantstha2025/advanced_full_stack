<x-layouts.app title="Courses">
    <h1>Courses</h1>
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>
    <div class="form-group" style="margin-top: 16px;">
        <label for="course-search">Search courses</label>
        <input type="search" id="course-search" placeholder="Search by course name...">
    </div>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @push('scripts')
        <script>
            const courseSearchInput = document.getElementById('course-search');
            const courseResults = document.getElementById('course-results');
            const courseSearchUrl = @json(route('courses.search'));
            const courseCsrfToken = document.querySelector('meta[name="csrf-token"]').content;
            let courseSearchTimeout;
            let courseSearchController = null;
            let courseSearchRequestId = 0;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function buildTableRow(course) {
                const showUrl = @json(url('/courses')) + '/' + encodeURIComponent(course.id);
                const editUrl = showUrl + '/edit';
                const fee = Number(course.fee).toFixed(2);

                return `
                    <tr>
                        <td>${escapeHtml(course.id)}</td>
                        <td>${escapeHtml(course.name)}</td>
                        <td>${escapeHtml(course.duration)} weeks</td>
                        <td>${escapeHtml(fee)}</td>
                        <td>${escapeHtml(course.difficulty)}</td>
                        <td>${course.is_active ? 'Yes' : 'No'}</td>
                        <td>
                            <a href="${showUrl}">View</a>
                            <a href="${editUrl}">Edit</a>
                            <form action="${showUrl}" method="POST" class="inline-form"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${escapeHtml(courseCsrfToken)}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn">Delete</button>
                            </form>
                        </td>
                    </tr>
                `;
            }

            async function searchCourses() {
                if (courseSearchController) {
                    courseSearchController.abort();
                }

                courseSearchController = new AbortController();
                const requestController = courseSearchController;
                const requestId = ++courseSearchRequestId;
                const params = new URLSearchParams({
                    search: courseSearchInput.value.trim(),
                });

                try {
                    const response = await fetch(`${courseSearchUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: requestController.signal,
                    });

                    if (!response.ok) {
                        throw new Error(`Search failed with status ${response.status}`);
                    }

                    const courses = await response.json();
                    if (requestId !== courseSearchRequestId) {
                        return;
                    }

                    courseResults.innerHTML = courses.length
                        ? courses.map(buildTableRow).join('')
                        : '<tr><td colspan="7">No courses found.</td></tr>';
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }
                    if (requestId === courseSearchRequestId) {
                        courseResults.innerHTML = '<tr><td colspan="7">Unable to search courses.</td></tr>';
                        console.error(error);
                    }
                }
            }

            courseSearchInput.addEventListener('input', () => {
                clearTimeout(courseSearchTimeout);
                courseSearchTimeout = setTimeout(searchCourses, 400);
            });
        </script>
    @endpush
</x-layouts.app>