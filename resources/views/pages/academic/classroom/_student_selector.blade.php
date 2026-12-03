@props([
    'students',
    'enrolledByYear' => [],
    'selectedStudentIds' => [],
])

<x-ui.card title="Penempatan Siswa (Opsional)" subtitle="Daftar siswa difilter berdasarkan jurusan dan tahun ajaran yang dipilih. Boleh dikosongkan dan diisi nanti.">
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="w-full sm:max-w-sm">
            <x-ui.input
                id="student-search"
                name="student_search"
                placeholder="Cari nama atau NIS siswa..."
            />
        </div>
        <div class="text-sm text-gray-500 dark:text-gray-400">
            Terpilih: <span id="selected-count" class="font-semibold text-primary">0</span> siswa
        </div>
    </div>

    <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
        <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
            <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 w-12 text-center">
                        <input
                            type="checkbox"
                            id="select-all-students"
                            class="rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary cursor-pointer"
                        >
                    </th>
                    <th class="px-4 py-3">NIS</th>
                    <th class="px-4 py-3">Nama Siswa</th>
                    <th class="px-4 py-3">L/P</th>
                    <th class="px-4 py-3">Jurusan</th>
                </tr>
            </thead>
            <tbody id="student-table-body" class="divide-y divide-gray-200 dark:divide-gray-800">
                <tr id="empty-filter-row">
                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                        Pilih Tahun Ajaran dan Jurusan terlebih dahulu untuk menampilkan daftar siswa.
                    </td>
                </tr>
                <tr id="no-student-match-row" class="hidden">
                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                        Tidak ada siswa yang tersedia untuk jurusan/tahun ajaran ini.
                    </td>
                </tr>
                @foreach ($students as $student)
                    <tr
                        class="student-row hidden hover:bg-gray-50 dark:hover:bg-gray-800/50"
                        data-student-id="{{ $student->id }}"
                        data-major-id="{{ $student->major_id }}"
                        data-name="{{ strtolower($student->name) }}"
                        data-nis="{{ strtolower($student->nis) }}"
                    >
                        <td class="px-4 py-3 text-center">
                            <input
                                type="checkbox"
                                name="student_ids[]"
                                value="{{ $student->id }}"
                                class="student-checkbox rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary cursor-pointer"
                                {{ in_array($student->id, old('student_ids', $selectedStudentIds)) ? 'checked' : '' }}
                            >
                        </td>
                        <td class="px-4 py-3">{{ $student->nis }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $student->name }}</td>
                        <td class="px-4 py-3">{{ $student->gender }}</td>
                        <td class="px-4 py-3">{{ $student->major->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-ui.card>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const enrolledByYear = @json($enrolledByYear);
        const academicYearSelect = document.getElementById('academic_year_id');
        const majorSelect = document.getElementById('major_id');
        const searchInput = document.getElementById('student-search');
        const selectAllCheckbox = document.getElementById('select-all-students');
        const studentRows = Array.from(document.querySelectorAll('.student-row'));
        const emptyFilterRow = document.getElementById('empty-filter-row');
        const noMatchRow = document.getElementById('no-student-match-row');
        const selectedCountEl = document.getElementById('selected-count');

        function updateSelectedCount() {
            const checked = document.querySelectorAll('.student-checkbox:checked').length;
            selectedCountEl.textContent = checked;
        }

        function filterStudents() {
            const yearId = academicYearSelect.value;
            const majorId = majorSelect.value;
            const enrolledSet = new Set((enrolledByYear[yearId] || []).map(String));
            const query = (searchInput.value || '').trim().toLowerCase();

            if (!yearId || !majorId) {
                emptyFilterRow.classList.remove('hidden');
                noMatchRow.classList.add('hidden');
                studentRows.forEach(row => {
                    row.classList.add('hidden');
                });
                selectAllCheckbox.checked = false;
                updateSelectedCount();
                return;
            }

            emptyFilterRow.classList.add('hidden');
            let visibleCount = 0;
            let visibleCheckedCount = 0;

            studentRows.forEach(row => {
                const studentId = row.getAttribute('data-student-id');
                const rowMajorId = row.getAttribute('data-major-id');
                const name = row.getAttribute('data-name') || '';
                const nis = row.getAttribute('data-nis') || '';
                const isAlreadyEnrolled = enrolledSet.has(studentId);
                const matchesMajor = rowMajorId === majorId;
                const matchesSearch = query === '' || name.includes(query) || nis.includes(query);

                if (!isAlreadyEnrolled && matchesMajor && matchesSearch) {
                    row.classList.remove('hidden');
                    visibleCount++;
                    if (row.querySelector('.student-checkbox').checked) {
                        visibleCheckedCount++;
                    }
                } else {
                    row.classList.add('hidden');
                    if (!matchesMajor || isAlreadyEnrolled) {
                        row.querySelector('.student-checkbox').checked = false;
                    }
                }
            });

            noMatchRow.classList.toggle('hidden', visibleCount > 0);
            selectAllCheckbox.checked = visibleCount > 0 && visibleCheckedCount === visibleCount;
            updateSelectedCount();
        }

        academicYearSelect.addEventListener('change', filterStudents);
        majorSelect.addEventListener('change', filterStudents);
        searchInput.addEventListener('input', filterStudents);

        selectAllCheckbox.addEventListener('change', function () {
            const isChecked = this.checked;
            studentRows.forEach(row => {
                if (!row.classList.contains('hidden')) {
                    row.querySelector('.student-checkbox').checked = isChecked;
                }
            });
            updateSelectedCount();
        });

        document.getElementById('student-table-body').addEventListener('change', function (e) {
            if (e.target.classList.contains('student-checkbox')) {
                updateSelectedCount();
            }
        });

        filterStudents();
    });
</script>
