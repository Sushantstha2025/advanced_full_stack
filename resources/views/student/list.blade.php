<x-layouts.app title="Students">
    <h1>Students</h1>
    <a href="{{ route('students.create') }}" class="btn">Create Student</a>
    <div class="form-group" style="margin-top: 16px;">
        <label for="student-search">Search students</label>
        <input type="search" id="student-search" placeholder="Search students...">
    </div>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body">
            <tr>
                <td colspan="5">Loading students...</td>
            </tr>
        </tbody>
    </table>
    <div style="margin-top: 16px;">
        <button type="button" id="student-previous" class="btn" disabled>Previous</button>
        <span id="student-page">1</span>
        <button type="button" id="student-next" class="btn" disabled>Next</button>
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
                        <tr>
                            <td>${escapeStudentHtml(student.id)}</td>
                            <td>${escapeStudentHtml(student.name)}</td>
                            <td>${escapeStudentHtml(student.email)}</td>
                            <td>${escapeStudentHtml(student.phone)}</td>
                            <td>
                                <a href="${showUrl}">View</a>
                                <a href="${editUrl}">Edit</a>
                                <form action="${showUrl}" method="POST" class="inline-form"
                                      onsubmit="return confirm('Are you sure you want to delete this record?')">
                                    <input type="hidden" name="_token" value="${escapeStudentHtml(studentCsrfToken)}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn">Delete</button>
                                </form>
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