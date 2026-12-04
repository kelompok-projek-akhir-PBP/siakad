@props([
    'students',
    'enrolledByYear' => [],
    'selectedStudentIds' => [],
    'isEdit' => false,
])

@php
    $initialSelectedIds = collect(old('student_ids', $selectedStudentIds))->map(fn ($id) => (int) $id)->all();
@endphp

@if ($isEdit)
    <x-ui.card title="Siswa di Kelas Ini" subtitle="Daftar siswa yang saat ini terdaftar di kelas ini. Klik Tambah Siswa untuk menambahkan siswa baru.">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="w-full sm:max-w-sm">
                <x-ui.input
                    id="enrolled-student-search"
                    name="enrolled_student_search"
                    placeholder="Cari nama atau NIS siswa di kelas..."
                />
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">
                    Total: <span id="enrolled-count" class="font-semibold text-primary">{{ count($initialSelectedIds) }}</span> siswa
                </span>
                <x-ui.button type="button" id="open-add-student-modal" variant="primary">
                    <x-lucide-plus class="w-4 h-4" />
                    Tambah Siswa
                </x-ui.button>
            </div>
        </div>

        <div class="max-h-96 overflow-y-auto overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                <thead class="sticky top-0 z-10 text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Nama Siswa</th>
                        <th class="px-4 py-3">L/P</th>
                        <th class="px-4 py-3">Jurusan</th>
                        <th class="px-4 py-3 w-24 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="enrolled-table-body" class="divide-y divide-gray-200 dark:divide-gray-800">
                    <tr id="empty-enrolled-row" class="{{ count($initialSelectedIds) > 0 ? 'hidden' : '' }}">
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            Belum ada siswa di kelas ini. Klik tombol "Tambah Siswa" untuk menambahkan.
                        </td>
                    </tr>
                    @foreach ($students as $student)
                        @if (in_array($student->id, $initialSelectedIds))
                            <tr
                                class="enrolled-row hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                data-student-id="{{ $student->id }}"
                                data-name="{{ strtolower($student->name) }}"
                                data-nis="{{ strtolower($student->nis) }}"
                            >
                                <td class="px-4 py-3">
                                    <input type="hidden" name="student_ids[]" value="{{ $student->id }}">
                                    {{ $student->nis }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $student->name }}</td>
                                <td class="px-4 py-3">{{ $student->gender }}</td>
                                <td class="px-4 py-3">{{ $student->major->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        class="remove-enrolled-btn inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20 rounded-md transition"
                                        title="Keluarkan dari kelas"
                                    >
                                        <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>

    {{-- Modal Tambah Siswa --}}
    <div id="add-student-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-3xl bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 flex flex-col max-h-[85vh]">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Tambah Siswa ke Kelas</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan siswa yang belum terdaftar di kelas lain pada tahun ajaran & jurusan ini.</p>
                </div>
                <button type="button" id="close-add-student-modal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <div class="p-5 flex-1 overflow-hidden flex flex-col">
                <div class="mb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="w-full sm:max-w-sm">
                        <x-ui.input
                            id="student-search"
                            name="modal_student_search"
                            placeholder="Cari nama atau NIS siswa..."
                        />
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Dipilih: <span id="selected-count" class="font-semibold text-primary">0</span> siswa
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="sticky top-0 z-10 text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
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
                            <tr id="empty-filter-row" class="hidden">
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                    Pilih Tahun Ajaran dan Jurusan terlebih dahulu untuk menampilkan daftar siswa.
                                </td>
                            </tr>
                            <tr id="no-student-match-row" class="hidden">
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                    Tidak ada siswa yang tersedia untuk ditambahkan.
                                </td>
                            </tr>
                            @foreach ($students as $student)
                                <tr
                                    class="student-row hidden hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                    data-student-id="{{ $student->id }}"
                                    data-major-id="{{ $student->major_id }}"
                                    data-name="{{ strtolower($student->name) }}"
                                    data-nis="{{ strtolower($student->nis) }}"
                                    data-display-nis="{{ $student->nis }}"
                                    data-display-name="{{ $student->name }}"
                                    data-display-gender="{{ $student->gender }}"
                                    data-display-major="{{ $student->major->name ?? '-' }}"
                                >
                                    <td class="px-4 py-3 text-center">
                                        <input
                                            type="checkbox"
                                            value="{{ $student->id }}"
                                            class="student-checkbox rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary cursor-pointer"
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
            </div>

            <div class="flex items-center justify-end gap-2 px-5 py-3 border-t border-gray-200 dark:border-gray-800">
                <x-ui.button type="button" id="cancel-add-student-modal" variant="outline">Batal</x-ui.button>
                <x-ui.button type="button" id="confirm-add-students" variant="primary">Tambahkan ke Kelas</x-ui.button>
            </div>
        </div>
    </div>
@else
    <x-ui.card title="Penempatan Siswa (Opsional)" subtitle="Daftar siswa difilter berdasarkan jurusan dan tahun ajaran yang dipilih. Boleh dikosongkan dan diisi nanti.">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="w-full sm:max-w-sm">
                <x-ui.input
                    id="student-search"
                    name="student_search"
                    placeholder="Cari nama atau NIS siswa..."
                />
            </div>
            <div class="flex items-center gap-4">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        id="toggle-selected-only"
                        class="rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary cursor-pointer"
                    >
                    <span>Hanya tampilkan yang terpilih</span>
                </label>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Terpilih: <span id="selected-count" class="font-semibold text-primary">0</span> siswa
                </div>
            </div>
        </div>

        <div class="max-h-96 overflow-y-auto overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                <thead class="sticky top-0 z-10 text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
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
                                    {{ in_array($student->id, $initialSelectedIds) ? 'checked' : '' }}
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
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const isEdit = @json($isEdit);
        const enrolledByYear = @json($enrolledByYear);
        const academicYearSelect = document.getElementById('academic_year_id');
        const majorSelect = document.getElementById('major_id');
        const searchInput = document.getElementById('student-search');
        const selectAllCheckbox = document.getElementById('select-all-students');
        const studentRows = Array.from(document.querySelectorAll('.student-row'));
        const emptyFilterRow = document.getElementById('empty-filter-row');
        const noMatchRow = document.getElementById('no-student-match-row');
        const selectedCountEl = document.getElementById('selected-count');
        const toggleSelectedOnly = document.getElementById('toggle-selected-only');

        function getEnrolledInClassIds() {
            if (!isEdit) return new Set();
            return new Set(
                Array.from(document.querySelectorAll('#enrolled-table-body .enrolled-row'))
                    .map(row => row.getAttribute('data-student-id'))
            );
        }

        function updateSelectedCount() {
            const checked = document.querySelectorAll('.student-checkbox:checked').length;
            selectedCountEl.textContent = checked;
        }

        function filterStudents() {
            const yearId = academicYearSelect.value;
            const majorId = majorSelect.value;
            const enrolledSet = new Set((enrolledByYear[yearId] || []).map(String));
            const inClassSet = getEnrolledInClassIds();
            const query = (searchInput.value || '').trim().toLowerCase();
            const selectedOnly = toggleSelectedOnly ? toggleSelectedOnly.checked : false;

            if (!yearId || !majorId) {
                emptyFilterRow.classList.remove('hidden');
                noMatchRow.classList.add('hidden');
                studentRows.forEach(row => row.classList.add('hidden'));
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
                const checkbox = row.querySelector('.student-checkbox');
                const isAlreadyEnrolled = enrolledSet.has(studentId) || inClassSet.has(studentId);
                const matchesMajor = rowMajorId === majorId;
                const matchesSearch = query === '' || name.includes(query) || nis.includes(query);
                const matchesSelectedOnly = !selectedOnly || checkbox.checked;

                if (!isAlreadyEnrolled && matchesMajor && matchesSearch && matchesSelectedOnly) {
                    row.classList.remove('hidden');
                    visibleCount++;
                    if (checkbox.checked) {
                        visibleCheckedCount++;
                    }
                } else {
                    row.classList.add('hidden');
                    if (!matchesMajor || isAlreadyEnrolled) {
                        checkbox.checked = false;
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
        if (toggleSelectedOnly) {
            toggleSelectedOnly.addEventListener('change', filterStudents);
        }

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
                if (toggleSelectedOnly && toggleSelectedOnly.checked) {
                    filterStudents();
                }
            }
        });

        if (isEdit) {
            const modal = document.getElementById('add-student-modal');
            const openBtn = document.getElementById('open-add-student-modal');
            const closeBtn = document.getElementById('close-add-student-modal');
            const cancelBtn = document.getElementById('cancel-add-student-modal');
            const confirmBtn = document.getElementById('confirm-add-students');
            const enrolledBody = document.getElementById('enrolled-table-body');
            const emptyEnrolledRow = document.getElementById('empty-enrolled-row');
            const enrolledCountEl = document.getElementById('enrolled-count');
            const enrolledSearchInput = document.getElementById('enrolled-student-search');

            function updateEnrolledState() {
                const rows = enrolledBody.querySelectorAll('.enrolled-row');
                enrolledCountEl.textContent = rows.length;
                emptyEnrolledRow.classList.toggle('hidden', rows.length > 0);
            }

            function openModal() {
                filterStudents();
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            openBtn.addEventListener('click', openModal);
            closeBtn.addEventListener('click', closeModal);
            cancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeModal();
            });

            confirmBtn.addEventListener('click', function () {
                studentRows.forEach(row => {
                    const checkbox = row.querySelector('.student-checkbox');
                    if (checkbox.checked) {
                        const id = row.getAttribute('data-student-id');
                        const nis = row.getAttribute('data-display-nis');
                        const name = row.getAttribute('data-display-name');
                        const gender = row.getAttribute('data-display-gender');
                        const major = row.getAttribute('data-display-major');

                        const tr = document.createElement('tr');
                        tr.className = 'enrolled-row hover:bg-gray-50 dark:hover:bg-gray-800/50';
                        tr.setAttribute('data-student-id', id);
                        tr.setAttribute('data-name', row.getAttribute('data-name'));
                        tr.setAttribute('data-nis', row.getAttribute('data-nis'));
                        tr.innerHTML = `
                            <td class="px-4 py-3">
                                <input type="hidden" name="student_ids[]" value="${id}">
                                ${nis}
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">${name}</td>
                            <td class="px-4 py-3">${gender}</td>
                            <td class="px-4 py-3">${major}</td>
                            <td class="px-4 py-3 text-center">
                                <button type="button" class="remove-enrolled-btn inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-red-600 hover:text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20 rounded-md transition" title="Keluarkan dari kelas">
                                    Hapus
                                </button>
                            </td>
                        `;
                        enrolledBody.appendChild(tr);
                        checkbox.checked = false;
                    }
                });

                updateEnrolledState();
                closeModal();
            });

            enrolledBody.addEventListener('click', function (e) {
                const removeBtn = e.target.closest('.remove-enrolled-btn');
                if (removeBtn) {
                    removeBtn.closest('.enrolled-row').remove();
                    updateEnrolledState();
                }
            });

            enrolledSearchInput.addEventListener('input', function () {
                const q = (this.value || '').trim().toLowerCase();
                enrolledBody.querySelectorAll('.enrolled-row').forEach(row => {
                    const name = row.getAttribute('data-name') || '';
                    const nis = row.getAttribute('data-nis') || '';
                    row.classList.toggle('hidden', q !== '' && !name.includes(q) && !nis.includes(q));
                });
            });
        }

        filterStudents();
    });
</script>
