@php
    $enrolledByYear ??= [];
    $selectedStudentIds ??= [];
    $isEdit ??= false;
    $initialSelectedIds = collect(old('student_ids', $selectedStudentIds))->map(fn ($id) => (int) $id)->all();
    $th = 'sticky top-0 z-10 bg-surface-muted px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-fg-muted';
    $tr = 'hover:bg-surface-muted/60';
@endphp

@if ($isEdit)
    <x-ui.card title="Siswa di kelas ini" subtitle="Perubahan baru tersimpan setelah kamu menekan Simpan perubahan.">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="w-full sm:max-w-sm">
                <x-ui.input id="enrolled-student-search" name="enrolled_student_search" icon="search" placeholder="Cari nama atau NIS..." />
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm text-fg-muted">Total <span id="enrolled-count" class="font-semibold text-fg">{{ count($initialSelectedIds) }}</span> siswa</span>
                <x-ui.button type="button" id="open-add-student-modal">
                    <x-lucide-plus class="h-4 w-4" /> Tambah siswa
                </x-ui.button>
            </div>
        </div>

        <div class="max-h-96 overflow-auto rounded-lg border border-line">
            <table class="w-full text-sm text-fg-soft">
                <thead>
                    <tr>
                        <th class="{{ $th }}">NIS</th>
                        <th class="{{ $th }}">Nama</th>
                        <th class="{{ $th }}">L/P</th>
                        <th class="{{ $th }}">Jurusan</th>
                        <th class="{{ $th }} w-16 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="enrolled-table-body" class="divide-y divide-line">
                    <tr id="empty-enrolled-row" class="{{ count($initialSelectedIds) > 0 ? 'hidden' : '' }}">
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-fg-muted">Belum ada siswa di kelas ini.</td>
                    </tr>
                    @foreach ($students as $student)
                        @if (in_array($student->id, $initialSelectedIds, true))
                            <tr class="enrolled-row {{ $tr }}" data-student-id="{{ $student->id }}"
                                data-name="{{ strtolower($student->name) }}" data-nis="{{ strtolower($student->nis) }}">
                                <td class="px-4 py-2.5">
                                    <input type="hidden" name="student_ids[]" value="{{ $student->id }}">
                                    {{ $student->nis }}
                                </td>
                                <td class="px-4 py-2.5 font-medium text-fg">{{ $student->name }}</td>
                                <td class="px-4 py-2.5">{{ $student->gender }}</td>
                                <td class="px-4 py-2.5">{{ $student->major->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <button type="button" title="Keluarkan dari kelas" aria-label="Keluarkan dari kelas"
                                            class="remove-enrolled-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-fg-muted hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400">
                                        <x-lucide-user-minus class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <x-ui.modal id="add-student-modal" title="Tambah siswa ke kelas" maxWidth="2xl">
        <p class="mb-3 text-xs text-fg-muted">Menampilkan siswa dengan jurusan yang sama dan belum punya kelas pada tahun ajaran ini.</p>

        <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="w-full sm:max-w-xs">
                <x-ui.input id="student-search" name="modal_student_search" icon="search" placeholder="Cari nama atau NIS..." />
            </div>
            <span class="text-sm text-fg-muted">Dipilih <span id="selected-count" class="font-semibold text-fg">0</span> siswa</span>
        </div>

        <div class="max-h-80 overflow-auto rounded-lg border border-line">
            <table class="w-full text-sm text-fg-soft">
                <thead>
                    <tr>
                        <th class="{{ $th }} w-10 text-center">
                            <input type="checkbox" id="select-all-students" class="cursor-pointer rounded border-line-strong accent-primary">
                        </th>
                        <th class="{{ $th }}">NIS</th>
                        <th class="{{ $th }}">Nama</th>
                        <th class="{{ $th }}">L/P</th>
                    </tr>
                </thead>
                <tbody id="student-table-body" class="divide-y divide-line">
                    <tr id="empty-filter-row" class="hidden">
                        <td colspan="4" class="px-4 py-10 text-center text-sm text-fg-muted">Pilih tahun ajaran dan jurusan dulu.</td>
                    </tr>
                    <tr id="no-student-match-row" class="hidden">
                        <td colspan="4" class="px-4 py-10 text-center text-sm text-fg-muted">Tidak ada siswa yang bisa ditambahkan.</td>
                    </tr>
                    @foreach ($students as $student)
                        <tr class="student-row hidden {{ $tr }}" data-student-id="{{ $student->id }}" data-major-id="{{ $student->major_id }}"
                            data-name="{{ strtolower($student->name) }}" data-nis="{{ strtolower($student->nis) }}"
                            data-display-nis="{{ $student->nis }}" data-display-name="{{ $student->name }}"
                            data-display-gender="{{ $student->gender }}" data-display-major="{{ $student->major->name ?? '-' }}">
                            <td class="px-4 py-2.5 text-center">
                                <input type="checkbox" value="{{ $student->id }}" class="student-checkbox cursor-pointer rounded border-line-strong accent-primary">
                            </td>
                            <td class="px-4 py-2.5">{{ $student->nis }}</td>
                            <td class="px-4 py-2.5 font-medium text-fg">{{ $student->name }}</td>
                            <td class="px-4 py-2.5">{{ $student->gender }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <x-ui.button type="button" id="cancel-add-student-modal" variant="outline" size="sm">Batal</x-ui.button>
            <x-ui.button type="button" id="confirm-add-students" size="sm">Tambahkan ke kelas</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
@else
    <x-ui.card title="Penempatan siswa" subtitle="Opsional. Daftar mengikuti tahun ajaran dan jurusan yang dipilih di atas, dan bisa diisi nanti.">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="w-full sm:max-w-sm">
                <x-ui.input id="student-search" name="student_search" icon="search" placeholder="Cari nama atau NIS..." />
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <label class="inline-flex cursor-pointer select-none items-center gap-2 text-sm text-fg-soft">
                    <input type="checkbox" id="toggle-selected-only" class="cursor-pointer rounded border-line-strong accent-primary">
                    Hanya yang terpilih
                </label>
                <span class="text-sm text-fg-muted">Terpilih <span id="selected-count" class="font-semibold text-fg">0</span> siswa</span>
            </div>
        </div>

        <div class="max-h-96 overflow-auto rounded-lg border border-line">
            <table class="w-full text-sm text-fg-soft">
                <thead>
                    <tr>
                        <th class="{{ $th }} w-10 text-center">
                            <input type="checkbox" id="select-all-students" class="cursor-pointer rounded border-line-strong accent-primary">
                        </th>
                        <th class="{{ $th }}">NIS</th>
                        <th class="{{ $th }}">Nama</th>
                        <th class="{{ $th }}">L/P</th>
                        <th class="{{ $th }}">Jurusan</th>
                    </tr>
                </thead>
                <tbody id="student-table-body" class="divide-y divide-line">
                    <tr id="empty-filter-row">
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-fg-muted">Pilih tahun ajaran dan jurusan dulu untuk menampilkan siswa.</td>
                    </tr>
                    <tr id="no-student-match-row" class="hidden">
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-fg-muted">Tidak ada siswa yang tersedia untuk jurusan dan tahun ajaran ini.</td>
                    </tr>
                    @foreach ($students as $student)
                        <tr class="student-row hidden {{ $tr }}" data-student-id="{{ $student->id }}" data-major-id="{{ $student->major_id }}"
                            data-name="{{ strtolower($student->name) }}" data-nis="{{ strtolower($student->nis) }}">
                            <td class="px-4 py-2.5 text-center">
                                <input type="checkbox" name="student_ids[]" value="{{ $student->id }}"
                                       class="student-checkbox cursor-pointer rounded border-line-strong accent-primary"
                                       @checked(in_array($student->id, $initialSelectedIds, true))>
                            </td>
                            <td class="px-4 py-2.5">{{ $student->nis }}</td>
                            <td class="px-4 py-2.5 font-medium text-fg">{{ $student->name }}</td>
                            <td class="px-4 py-2.5">{{ $student->gender }}</td>
                            <td class="px-4 py-2.5">{{ $student->major->name ?? '-' }}</td>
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

        const yearSelect = document.getElementById('academic_year_id');
        const majorSelect = document.getElementById('major_id');
        const searchInput = document.getElementById('student-search');
        const selectAll = document.getElementById('select-all-students');
        const studentRows = Array.from(document.querySelectorAll('.student-row'));
        const emptyFilterRow = document.getElementById('empty-filter-row');
        const noMatchRow = document.getElementById('no-student-match-row');
        const selectedCountEl = document.getElementById('selected-count');
        const selectedOnlyToggle = document.getElementById('toggle-selected-only');

        // Enter di kotak cari jangan men-submit form kelas
        document.querySelectorAll('#student-search, #enrolled-student-search').forEach(input => {
            input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        });

        const el = (tag, cls, text) => {
            const node = document.createElement(tag);
            if (cls) node.className = cls;
            if (text !== undefined) node.textContent = text;
            return node;
        };

        function enrolledInClassIds() {
            if (!isEdit) return new Set();
            return new Set(Array.from(document.querySelectorAll('#enrolled-table-body .enrolled-row')).map(r => r.dataset.studentId));
        }

        function updateSelectedCount() {
            selectedCountEl.textContent = document.querySelectorAll('.student-checkbox:checked').length;
        }

        function filterStudents() {
            const yearId = yearSelect.value;
            const majorId = majorSelect.value;
            const enrolledSet = new Set((enrolledByYear[yearId] || []).map(String));
            const inClassSet = enrolledInClassIds();
            const query = (searchInput.value || '').trim().toLowerCase();
            const selectedOnly = selectedOnlyToggle ? selectedOnlyToggle.checked : false;

            if (!yearId || !majorId) {
                emptyFilterRow.classList.remove('hidden');
                noMatchRow.classList.add('hidden');
                studentRows.forEach(row => row.classList.add('hidden'));
                selectAll.checked = false;
                updateSelectedCount();
                return;
            }

            emptyFilterRow.classList.add('hidden');
            let visible = 0;
            let visibleChecked = 0;

            studentRows.forEach(row => {
                const id = row.dataset.studentId;
                const checkbox = row.querySelector('.student-checkbox');
                const taken = enrolledSet.has(id) || inClassSet.has(id);
                const sameMajor = row.dataset.majorId === majorId;
                const matchSearch = query === '' || row.dataset.name.includes(query) || row.dataset.nis.includes(query);
                const matchSelected = !selectedOnly || checkbox.checked;

                if (!taken && sameMajor && matchSearch && matchSelected) {
                    row.classList.remove('hidden');
                    visible++;
                    if (checkbox.checked) visibleChecked++;
                } else {
                    row.classList.add('hidden');
                    if (!sameMajor || taken) checkbox.checked = false;
                }
            });

            noMatchRow.classList.toggle('hidden', visible > 0);
            selectAll.checked = visible > 0 && visibleChecked === visible;
            updateSelectedCount();
        }

        yearSelect.addEventListener('change', filterStudents);
        majorSelect.addEventListener('change', filterStudents);
        searchInput.addEventListener('input', filterStudents);
        if (selectedOnlyToggle) selectedOnlyToggle.addEventListener('change', filterStudents);

        selectAll.addEventListener('change', function () {
            studentRows.forEach(row => {
                if (!row.classList.contains('hidden')) row.querySelector('.student-checkbox').checked = this.checked;
            });
            updateSelectedCount();
        });

        document.getElementById('student-table-body').addEventListener('change', e => {
            if (!e.target.classList.contains('student-checkbox')) return;
            updateSelectedCount();
            if (selectedOnlyToggle && selectedOnlyToggle.checked) filterStudents();
        });

        if (isEdit) {
            const modal = document.getElementById('add-student-modal');
            const enrolledBody = document.getElementById('enrolled-table-body');
            const emptyEnrolledRow = document.getElementById('empty-enrolled-row');
            const enrolledCountEl = document.getElementById('enrolled-count');
            const CELL = 'px-4 py-2.5';

            function updateEnrolledState() {
                const rows = enrolledBody.querySelectorAll('.enrolled-row');
                enrolledCountEl.textContent = rows.length;
                emptyEnrolledRow.classList.toggle('hidden', rows.length > 0);
            }

            function buildEnrolledRow(src) {
                const tr = el('tr', 'enrolled-row hover:bg-surface-muted/60');
                tr.dataset.studentId = src.dataset.studentId;
                tr.dataset.name = src.dataset.name;
                tr.dataset.nis = src.dataset.nis;

                const nisTd = el('td', CELL);
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'student_ids[]';
                hidden.value = src.dataset.studentId;
                nisTd.append(hidden, document.createTextNode(src.dataset.displayNis));

                const btnTd = el('td', CELL + ' text-center');
                const btn = el('button', 'remove-enrolled-btn inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-fg-muted hover:bg-red-500/10 hover:text-red-600');
                btn.type = 'button';
                btn.title = 'Keluarkan dari kelas';
                btn.setAttribute('aria-label', 'Keluarkan dari kelas');
                btn.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
                btnTd.appendChild(btn);

                tr.append(
                    nisTd,
                    el('td', CELL + ' font-medium text-fg', src.dataset.displayName),
                    el('td', CELL, src.dataset.displayGender),
                    el('td', CELL, src.dataset.displayMajor),
                    btnTd
                );
                return tr;
            }

            const openModal = () => { filterStudents(); modal.showModal(); };

            document.getElementById('open-add-student-modal').addEventListener('click', openModal);
            document.getElementById('cancel-add-student-modal').addEventListener('click', () => modal.close());

            document.getElementById('confirm-add-students').addEventListener('click', () => {
                studentRows.forEach(row => {
                    const checkbox = row.querySelector('.student-checkbox');
                    if (!checkbox.checked) return;
                    enrolledBody.appendChild(buildEnrolledRow(row));
                    checkbox.checked = false;
                });
                updateEnrolledState();
                modal.close();
            });

            enrolledBody.addEventListener('click', e => {
                const btn = e.target.closest('.remove-enrolled-btn');
                if (!btn) return;
                btn.closest('.enrolled-row').remove();
                updateEnrolledState();
            });

            document.getElementById('enrolled-student-search').addEventListener('input', function () {
                const q = (this.value || '').trim().toLowerCase();
                enrolledBody.querySelectorAll('.enrolled-row').forEach(row => {
                    row.classList.toggle('hidden', q !== '' && !row.dataset.name.includes(q) && !row.dataset.nis.includes(q));
                });
            });
        }

        filterStudents();
    });
</script>