<x-layout.main title="Atur Jadwal Pelajaran">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">
                {{ $editable ? 'Atur Jadwal' : 'Jadwal' }}: {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $classroom->major->name ?? '-' }} &bull; Tahun Ajaran {{ $classroom->academic_year->name ?? '-' }} &bull; Wali Kelas: {{ $classroom->teacher->name ?? '-' }}
            </p>
        </div>
        <div>
            <x-ui.button href="{{ route('schedules.index', ['semester_id' => $selectedSemesterId]) }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Panel Kiri: Daftar Mapel (Draggable) --}}
        <div class="lg:col-span-3">
            <x-ui.card title="Daftar Mata Pelajaran" :subtitle="$editable ? 'Seret ke tabel jadwal' : 'Mata pelajaran kelas ini'">
                @if ($assignments->isEmpty())
                    <div class="py-6 text-center text-sm text-gray-500">
                        Belum ada penugasan mengajar untuk kelas ini.
                        <div class="mt-2">
                            <x-ui.button href="{{ route('teaching-assignments.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId]) }}" variant="outline" size="sm">
                                Atur Mapel
                            </x-ui.button>
                        </div>
                    </div>
                @else
                    <div id="assignment-list" class="space-y-3 max-h-[70vh] overflow-y-auto pr-1"></div>
                @endif
            </x-ui.card>
        </div>

        {{-- Panel Kanan: Timetable Grid --}}
        <div class="lg:col-span-9">
            <x-ui.card title="Tabel Jadwal Pelajaran">
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase">
                            <tr>
                                <th class="px-3 py-3 border-b border-r border-gray-200 dark:border-gray-700 w-32">Jam / Slot</th>
                                @foreach ($days as $dayNum => $dayName)
                                    <th class="px-3 py-3 border-b border-r last:border-r-0 border-gray-200 dark:border-gray-700 text-center min-w-[140px]">
                                        {{ $dayName }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody id="timetable-body" class="divide-y divide-gray-200 dark:divide-gray-800"></tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center justify-end gap-3">
                    @can('academic.schedule.edit')
                    <x-ui.button type="button" id="save-schedule-btn" variant="primary">
                        Simpan Jadwal
                    </x-ui.button>
                    @endcan
                </div>
            </x-ui.card>
        </div>
    </div>

    @php
        $jsSlots = $periodSlots->map(fn ($s) => [
            'id' => $s->id,
            'slot_number' => $s->slot_number,
            'label' => $s->label,
            'start_time' => substr($s->start_time, 0, 5),
            'end_time' => substr($s->end_time, 0, 5),
            'is_break' => (bool) $s->is_break,
        ])->values();

        $jsAssignments = $assignments->map(fn ($a) => [
            'id' => $a->id,
            'subject_name' => $a->subject->name ?? '-',
            'teacher_name' => $a->teacher->name ?? '-',
            'weekly_jp_target' => (int) $a->weekly_jp_target,
        ])->values();

        $slotNumberById = $periodSlots->pluck('slot_number', 'id');
        $jsInitialSchedules = $schedules->map(function ($s) use ($periodSlots, $slotNumberById) {
            $startNum = $slotNumberById[$s->start_slot_id] ?? 0;
            $endNum = $slotNumberById[$s->end_slot_id] ?? 0;
            $jpCount = $periodSlots
                ->where('is_break', false)
                ->whereBetween('slot_number', [$startNum, $endNum])
                ->count();

            return [
                'uid' => 'db_' . $s->id,
                'teaching_assignment_id' => $s->teaching_assignment_id,
                'day_of_week' => (int) $s->day_of_week,
                'start_slot_id' => $s->start_slot_id,
                'jp_count' => max(1, $jpCount),
            ];
        })->values();
    @endphp

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const slots = @json($jsSlots);
            const assignments = @json($jsAssignments);
            const days = @json($days);
            const editable = @json($editable);
            let draftSchedules = @json($jsInitialSchedules);

            const slotsById = Object.fromEntries(slots.map(s => [s.id, s]));
            const assignmentsById = Object.fromEntries(assignments.map(a => [a.id, a]));

            let draggedAssignmentId = null;
            let draggedJpCount = 1;
            let uidCounter = 1;

            function getScheduleSlotIds(item) {
                const startSlot = slotsById[item.start_slot_id];
                if (!startSlot) return [];
                return slots
                    .filter(s => !s.is_break && s.slot_number >= startSlot.slot_number)
                    .slice(0, item.jp_count)
                    .map(s => s.id);
            }

            function getUsedJp(assignmentId) {
                return draftSchedules
                    .filter(s => s.teaching_assignment_id == assignmentId)
                    .reduce((sum, s) => sum + s.jp_count, 0);
            }

            function renderAssignments() {
                const container = document.getElementById('assignment-list');
                if (!container) return;

                container.innerHTML = '';

                assignments.forEach(a => {
                    const usedJp = getUsedJp(a.id);
                    const remainingJp = Math.max(0, a.weekly_jp_target - usedJp);
                    const isDone = remainingJp <= 0;

                    const card = document.createElement('div');
                    card.setAttribute('draggable', !editable || isDone ? 'false' : 'true');
                    card.setAttribute('data-assignment-id', a.id);
                    card.className = `assignment-card p-3 rounded-lg border transition select-none ${
                        isDone
                            ? 'bg-gray-50 dark:bg-gray-800/40 border-gray-200 dark:border-gray-800 opacity-60 cursor-not-allowed'
                            : (editable
                                ? 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-700 hover:border-primary shadow-sm cursor-grab active:cursor-grabbing'
                                : 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-700')
                    }`;

                    let selectHtml = '';
                    if (editable && !isDone) {
                        const defaultJp = Math.min(2, remainingJp);
                        let options = '';
                        for (let i = 1; i <= remainingJp; i++) {
                            options += `<option value="${i}" ${i === defaultJp ? 'selected' : ''}>${i} JP</option>`;
                        }
                        selectHtml = `
                            <div class="mt-2 pt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                                <label class="text-xs text-gray-500 dark:text-gray-400">Durasi drop:</label>
                                <select class="jp-select text-xs rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 py-0.5 px-2">
                                    ${options}
                                </select>
                            </div>
                        `;
                    }

                    card.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-medium text-sm text-gray-900 dark:text-gray-100">${a.subject_name}</div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium shrink-0 ${
                                isDone
                                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                    : 'bg-primary/10 text-primary'
                            }">${usedJp}/${a.weekly_jp_target} JP</span>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">${a.teacher_name}</div>
                        ${selectHtml}
                    `;

                    if (editable && !isDone) {
                        card.addEventListener('dragstart', function (e) {
                            draggedAssignmentId = parseInt(this.getAttribute('data-assignment-id'), 10);
                            const jpSelect = this.querySelector('.jp-select');
                            draggedJpCount = jpSelect ? parseInt(jpSelect.value, 10) : 1;
                            e.dataTransfer.effectAllowed = 'move';
                        });
                    }

                    container.appendChild(card);
                });
            }

            function renderTimetable() {
                const tbody = document.getElementById('timetable-body');
                tbody.innerHTML = '';

                slots.forEach((slot, slotIndex) => {
                    const tr = document.createElement('tr');

                    if (slot.is_break) {
                        tr.className = 'bg-amber-50/70 dark:bg-amber-900/10';
                        tr.innerHTML = `
                            <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 font-medium text-amber-800 dark:text-amber-300">
                                <div>${slot.label}</div>
                                <div class="text-[11px] opacity-75">${slot.start_time} - ${slot.end_time}</div>
                            </td>
                            <td colspan="${Object.keys(days).length}" class="px-3 py-2 text-center font-medium text-amber-700 dark:text-amber-300 tracking-wide uppercase">
                                ${slot.label}
                            </td>
                        `;
                        tbody.appendChild(tr);
                        return;
                    }

                    const timeTd = document.createElement('td');
                    timeTd.className = 'px-3 py-2.5 border-r border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30';
                    timeTd.innerHTML = `
                        <div class="font-semibold text-gray-800 dark:text-gray-200">${slot.label}</div>
                        <div class="text-[11px] text-gray-500">${slot.start_time} - ${slot.end_time}</div>
                    `;
                    tr.appendChild(timeTd);

                    Object.keys(days).forEach(dayKey => {
                        const dayNum = parseInt(dayKey, 10);

                        const matched = draftSchedules.find(item => {
                            if (item.day_of_week !== dayNum) return false;
                            return getScheduleSlotIds(item).includes(slot.id);
                        });

                        if (!matched) {
                            const td = document.createElement('td');
                            td.className = 'drop-cell p-1.5 border-r last:border-r-0 border-gray-200 dark:border-gray-700 align-top h-16 transition';
                            td.setAttribute('data-day', dayNum);
                            td.setAttribute('data-slot-id', slot.id);

                            if (editable) {
                                td.addEventListener('dragover', function (e) {
                                    e.preventDefault();
                                    this.classList.add('bg-primary/10');
                                });
                                td.addEventListener('dragleave', function () {
                                    this.classList.remove('bg-primary/10');
                                });
                                td.addEventListener('drop', function (e) {
                                    e.preventDefault();
                                    this.classList.remove('bg-primary/10');
                                    handleDrop(dayNum, slot.id);
                                });
                            }

                            tr.appendChild(td);
                            return;
                        }

                        const prevSlot = slotIndex > 0 ? slots[slotIndex - 1] : null;
                        const isSegmentStart = (matched.start_slot_id === slot.id) || (prevSlot && prevSlot.is_break);

                        if (isSegmentStart) {
                            const coveredIds = getScheduleSlotIds(matched);
                            let segmentSpan = 0;
                            for (let i = slotIndex; i < slots.length; i++) {
                                const checkSlot = slots[i];
                                if (checkSlot.is_break || !coveredIds.includes(checkSlot.id)) {
                                    break;
                                }
                                segmentSpan++;
                            }
                            segmentSpan = Math.max(1, segmentSpan);

                            const assignment = assignmentsById[matched.teaching_assignment_id];
                            const endSlotId = coveredIds[coveredIds.length - 1];
                            const startLabel = slotsById[matched.start_slot_id]?.label || '';
                            const endLabel = slotsById[endSlotId]?.label || '';

                            const td = document.createElement('td');
                            td.setAttribute('rowspan', segmentSpan);
                            td.className = 'p-1.5 border-r last:border-r-0 border-gray-200 dark:border-gray-700 align-top h-16';
                            td.innerHTML = `
                                <div class="h-full min-h-[52px] p-2 rounded-md bg-primary/10 border border-primary/30 text-gray-800 dark:text-gray-100 relative flex flex-col justify-between">
                                    ${editable ? `<button
                                        type="button"
                                        data-uid="${matched.uid}"
                                        class="remove-draft-btn absolute top-1 right-1 w-5 h-5 rounded-full bg-red-500 text-white text-xs flex items-center justify-center hover:bg-red-600"
                                        title="Hapus jadwal"
                                    >&times;</button>` : ''}
                                    <div>
                                        <div class="font-semibold text-xs text-primary pr-5 leading-tight">${assignment?.subject_name || '-'}</div>
                                        <div class="text-[11px] text-gray-600 dark:text-gray-300 mt-0.5 truncate">${assignment?.teacher_name || '-'}</div>
                                    </div>
                                    <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-1">${startLabel} - ${endLabel}</div>
                                </div>
                            `;

                            td.querySelector('.remove-draft-btn')?.addEventListener('click', function () {
                                const uid = this.getAttribute('data-uid');
                                draftSchedules = draftSchedules.filter(s => s.uid !== uid);
                                renderAssignments();
                                renderTimetable();
                            });

                            tr.appendChild(td);
                        }
                    });

                    tbody.appendChild(tr);
                });
            }

            function handleDrop(dayNum, startSlotId) {
                if (!draggedAssignmentId) return;

                const startSlot = slotsById[startSlotId];
                const candidateSlotIds = slots
                    .filter(s => !s.is_break && s.slot_number >= startSlot.slot_number)
                    .slice(0, draggedJpCount)
                    .map(s => s.id);

                if (candidateSlotIds.length < draggedJpCount) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Slot Tidak Cukup',
                        text: 'Jumlah slot jam pelajaran yang tersisa di hari ini tidak mencukupi.',
                    });
                    return;
                }

                const hasOverlap = draftSchedules.some(item => {
                    if (item.day_of_week !== dayNum) return false;
                    const existingIds = getScheduleSlotIds(item);
                    return candidateSlotIds.some(id => existingIds.includes(id));
                });

                if (hasOverlap) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Slot Terisi',
                        text: 'Slot waktu tersebut sudah terisi di kelas ini.',
                    });
                    return;
                }

                draftSchedules.push({
                    uid: 'draft_' + (uidCounter++),
                    teaching_assignment_id: draggedAssignmentId,
                    day_of_week: dayNum,
                    start_slot_id: startSlotId,
                    jp_count: draggedJpCount,
                });

                draggedAssignmentId = null;
                renderAssignments();
                renderTimetable();
            }

            document.getElementById('save-schedule-btn')?.addEventListener('click', async function () {
                const btn = this;
                btn.disabled = true;

                try {
                    const response = await fetch("{{ route('schedules.batch') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            classroom_id: {{ $classroom->id }},
                            semester_id: {{ $selectedSemesterId }},
                            items: draftSchedules.map(s => ({
                                teaching_assignment_id: s.teaching_assignment_id,
                                day_of_week: s.day_of_week,
                                start_slot_id: s.start_slot_id,
                                jp_count: s.jp_count,
                            })),
                        }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menyimpan',
                            text: data.message || 'Terjadi kesalahan saat menyimpan jadwal.',
                        });
                        return;
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: data.message || 'Jadwal pelajaran berhasil disimpan.',
                        confirmButtonText: 'OK',
                    });
                } catch (err) {
                    console.error(err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan jaringan.',
                    });
                } finally {
                    btn.disabled = false;
                }
            });

            renderAssignments();
            renderTimetable();
        });
    </script>
</x-layout.main>
