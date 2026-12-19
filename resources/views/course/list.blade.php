<x-layouts.app title="Courses">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Courses</h1>
            <p class="mt-1 text-sm text-gray-600">Search and manage the institute's course catalog.</p>
        </div>
        <a href="{{ route('courses.create') }}" class="rounded-md bg-blue-600 px-4 py-2 text-center font-medium text-white hover:bg-blue-700">Create Course</a>
    </div>

    <div class="mb-6 space-y-2">
        <label for="course-search" class="block text-sm font-medium text-gray-700">Search courses</label>
        <input type="search" id="course-search" placeholder="Search by course name..."
               class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30 md:max-w-md">
    </div>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div class="overflow-x-auto rounded-md border border-gray-200 bg-white">
        <table class="w-full min-w-[600px] text-left text-sm">
        <thead class="bg-gray-100 text-gray-700">
            <tr>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">ID</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Name</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Duration</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Fee</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Difficulty</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Active</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Actions</th>
            </tr>
        </thead>
        <tbody id="course-results" class="divide-y divide-gray-200">
            @forelse($courses as $course)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->id }}</td>
                    <td class="px-4 py-3 font-medium whitespace-nowrap">{{ $course->name }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->duration }} weeks</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ number_format($course->fee, 2) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->difficulty }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2 whitespace-nowrap">
                            <a href="{{ route('courses.show', $course) }}" class="font-medium text-blue-600 hover:text-blue-800">View</a>
                            <a href="{{ route('courses.edit', $course) }}" class="font-medium text-blue-600 hover:text-blue-800">Edit</a>
                            <x-delete-form :action="route('courses.destroy', $course)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
        </table>
    </div>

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
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.id)}</td>
                        <td class="px-4 py-3 font-medium whitespace-nowrap">${escapeHtml(course.name)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.duration)} weeks</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(fee)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.difficulty)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${course.is_active ? 'Yes' : 'No'}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2 whitespace-nowrap">
                                <a href="${showUrl}" class="font-medium text-blue-600 hover:text-blue-800">View</a>
                                <a href="${editUrl}" class="font-medium text-blue-600 hover:text-blue-800">Edit</a>
                                <form action="${showUrl}" method="POST" class="inline"
                                      onsubmit="return confirm('Are you sure you want to delete this record?')">
                                    <input type="hidden" name="_token" value="${escapeHtml(courseCsrfToken)}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="cursor-pointer rounded-md border border-red-200 bg-white px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50">Delete</button>
                                </form>
                            </div>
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