<x-layouts.app title="Students">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Students</h1>
            <p class="mt-1 text-sm text-gray-600">Search and manage enrolled students.</p>
        </div>
        <a href="{{ route('students.create') }}" class="rounded-md bg-blue-600 px-4 py-2 text-center font-medium text-white hover:bg-blue-700">Create Student</a>
    </div>

    <div class="mb-6 space-y-2">
        <label for="student-search" class="block text-sm font-medium text-gray-700">Search students</label>
        <input type="search" id="student-search" placeholder="Search students..."
               class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30 md:max-w-md">
    </div>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div class="overflow-x-auto rounded-md border border-gray-200 bg-white">
        <table class="w-full min-w-[600px] text-left text-sm">
        <thead class="bg-gray-100 text-gray-700">
            <tr>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">ID</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Name</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Email</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Phone</th>
                <th class="px-4 py-3 font-semibold whitespace-nowrap">Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body" class="divide-y divide-gray-200">
            <tr>
                <td colspan="5">Loading students...</td>
            </tr>
        </tbody>
        </table>
    </div>
    <div class="mt-4 flex items-center justify-center gap-3 sm:justify-end">
        <button type="button" id="student-previous" class="cursor-pointer rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50" disabled>Previous</button>
        <span id="student-page" class="text-sm font-medium text-gray-700">1</span>
        <button type="button" id="student-next" class="cursor-pointer rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50" disabled>Next</button>
    </div>

    @push('scripts')
        <script>
            let currentStudentPage = 1;
            let lastStudentPage = 1;
            let studentController = null;
            let studentSearchTimeout;
            const studentSearchInput = document.getElementById('student-search');
            const studentTableBody = document.getElementById('student-table-body');
            const studentPrevious = document.getElementById('student-previous');
            const studentNext = document.getElementById('student-next');
            const studentPageLabel = document.getElementById('student-page');
            const studentDataUrl = @json(route('students.data'));
            const studentCsrfToken = document.querySelector('meta[name="csrf-token"]').content;

            function escapeStudentHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function renderStudents(data) {
                studentTableBody.innerHTML = '';

                if (!data.students || data.students.length === 0) {
                    studentTableBody.innerHTML = '<tr><td colspan="5">No students found.</td></tr>';
                    return;
                }

                studentTableBody.innerHTML = data.students.map((student) => {
                    const showUrl = @json(url('/students')) + '/' + encodeURIComponent(student.id);
                    const editUrl = showUrl + '/edit';

                    return `
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">${escapeStudentHtml(student.id)}</td>
                            <td class="px-4 py-3 font-medium whitespace-nowrap">${escapeStudentHtml(student.name)}</td>
                            <td class="px-4 py-3 whitespace-nowrap">${escapeStudentHtml(student.email)}</td>
                            <td class="px-4 py-3 whitespace-nowrap">${escapeStudentHtml(student.phone)}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    <a href="${showUrl}" class="font-medium text-blue-600 hover:text-blue-800">View</a>
                                    <a href="${editUrl}" class="font-medium text-blue-600 hover:text-blue-800">Edit</a>
                                    <form action="${showUrl}" method="POST" class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this record?')">
                                        <input type="hidden" name="_token" value="${escapeStudentHtml(studentCsrfToken)}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="cursor-pointer rounded-md border border-red-200 bg-white px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            function updateStudentPagination(page, lastPage) {
                currentStudentPage = page;
                lastStudentPage = lastPage;
                studentPageLabel.textContent = String(page);
                studentPrevious.disabled = page <= 1;
                studentNext.disabled = page >= lastPage;
            }

            async function loadStudents(page = 1) {
                if (studentController) {
                    studentController.abort();
                }

                studentController = new AbortController();
                const requestController = studentController;
                const params = new URLSearchParams({
                    search: studentSearchInput.value.trim(),
                    page: String(page),
                });

                try {
                    const response = await fetch(`${studentDataUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: requestController.signal,
                    });

                    if (!response.ok) {
                        throw new Error(`Student data failed with status ${response.status}`);
                    }

                    const data = await response.json();
                    renderStudents(data);
                    updateStudentPagination(data.current_page, data.last_page);
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }
                    studentTableBody.innerHTML = '<tr><td colspan="5">Unable to load students.</td></tr>';
                    console.error(error);
                }
            }

            studentPrevious.addEventListener('click', () => {
                if (currentStudentPage > 1) {
                    loadStudents(currentStudentPage - 1);
                }
            });

            studentNext.addEventListener('click', () => {
                if (currentStudentPage < lastStudentPage) {
                    loadStudents(currentStudentPage + 1);
                }
            });

            studentSearchInput.addEventListener('input', () => {
                clearTimeout(studentSearchTimeout);
                studentSearchTimeout = setTimeout(() => {
                    currentStudentPage = 1;
                    loadStudents(1);
                }, 400);
            });

            document.addEventListener('DOMContentLoaded', () => {
                loadStudents(1);
            });
        </script>
    @endpush
</x-layouts.app>