@use('App\Support\ClassroomName')

<x-layout.main title="Atur Jadwal Pelajaran">
    <x-ui.page-header :title="'Jadwal '.ClassroomName::of($classroom)"
                      :subtitle="($classroom->major->name ?? '-').' - '.($classroom->academic_year->name ?? '-').' - Wali kelas: '.($classroom->teacher->name ?? '-')"
                      :back="route('schedules.index', ['semester_id' => $selectedSemesterId])" back-label="Jadwal Pelajaran">
        <x-slot:actions>
            <span id="dirty-chip" class="hidden items-center gap-1.5 rounded-md bg-amber-500/10 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/25 dark:text-amber-400">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Belum disimpan
            </span>
            <x-ui.button type="button" id="save-schedule-btn">
                <x-lucide-save class="h-4 w-4" /> Simpan jadwal
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
        {{-- Kiri: mata pelajaran yang bisa diseret --}}
        <div class="lg:sticky lg:top-20 lg:col-span-3">
            <x-ui.card title="Mata pelajaran" subtitle="Seret ke tabel jadwal">
                @if ($assignments->isEmpty())
                    <div class="py-4 text-center">
                        <p class="text-sm text-fg-muted">Belum ada penugasan mengajar untuk kelas ini.</p>
                        <x-ui.button size="sm" variant="outline" class="mt-3"
                                     :href="route('teaching-assignments.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId])">
                            Atur mapel
                        </x-ui.button>
                    </div>
                @else
                    <div id="assignment-list" class="max-h-[65vh] space-y-2.5 overflow-y-auto pr-1"></div>
                @endif
            </x-ui.card>
        </div>

        {{-- Kanan: grid jadwal --}}
        <div class="lg:col-span-9">
            <div class="overflow-hidden rounded-xl border border-line bg-surface shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="bg-surface-muted/70">
                            <tr>
                                <th class="w-32 border-b border-r border-line px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-fg-muted">Jam</th>
                                @foreach ($days as $dayName)
                                    <th class="min-w-[140px] border-b border-r border-line px-3 py-3 text-center text-[11px] font-semibold uppercase tracking-wider text-fg-muted last:border-r-0">{{ $dayName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody id="timetable-body"></tbody>
                    </table>
                </div>
            </div>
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
            $jpCount = $periodSlots->where('is_break', false)->whereBetween('slot_number', [$startNum, $endNum])->count();

            return [
                'uid' => 'db_'.$s->id,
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
            let draftSchedules = @json($jsInitialSchedules);

            const slotsById = Object.fromEntries(slots.map(s => [s.id, s]));
            const assignmentsById = Object.fromEntries(assignments.map(a => [a.id, a]));

            const TONES = [
                { bg: 'bg-sky-500/10', bd: 'border-sky-500/30', tx: 'text-sky-700 dark:text-sky-300' },
                { bg: 'bg-emerald-500/10', bd: 'border-emerald-500/30', tx: 'text-emerald-700 dark:text-emerald-300' },
                { bg: 'bg-violet-500/10', bd: 'border-violet-500/30', tx: 'text-violet-700 dark:text-violet-300' },
                { bg: 'bg-amber-500/10', bd: 'border-amber-500/30', tx: 'text-amber-700 dark:text-amber-300' },
                { bg: 'bg-rose-500/10', bd: 'border-rose-500/30', tx: 'text-rose-700 dark:text-rose-300' },
                { bg: 'bg-teal-500/10', bd: 'border-teal-500/30', tx: 'text-teal-700 dark:text-teal-300' },
            ];
            const toneOf = id => TONES[Math.max(0, assignments.findIndex(a => a.id === id)) % TONES.length];
            const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const dirtyChip = document.getElementById('dirty-chip');
            let dirty = false;
            function setDirty(value) {
                dirty = value;
                dirtyChip.classList.toggle('hidden', !value);
                dirtyChip.classList.toggle('inline-flex', value);
            }
            window.addEventListener('beforeunload', e => {
                if (dirty) { e.preventDefault(); e.returnValue = ''; }
            });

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
                    const used = getUsedJp(a.id);
                    const remaining = Math.max(0, a.weekly_jp_target - used);
                    const done = remaining <= 0;
                    const tone = toneOf(a.id);

                    const card = document.createElement('div');
                    card.setAttribute('draggable', done ? 'false' : 'true');
                    card.dataset.assignmentId = a.id;
                    card.className = 'rounded-lg border p-3 select-none transition-colors ' + (done
                        ? 'cursor-not-allowed border-line bg-surface-muted/50 opacity-60'
                        : 'cursor-grab border-line-strong bg-surface shadow-xs hover:border-primary active:cursor-grabbing');

                    let selectHtml = '';
                    if (!done) {
                        const defaultJp = Math.min(2, remaining);
                        let options = '';
                        for (let i = 1; i <= remaining; i++) {
                            options += `<option value="${i}" ${i === defaultJp ? 'selected' : ''}>${i} JP</option>`;
                        }
                        selectHtml = `
                            <div class="mt-2 flex items-center justify-between gap-2 border-t border-line pt-2">
                                <label class="text-xs text-fg-muted">Durasi saat dilepas</label>
                                <select class="jp-select rounded-md border border-line-strong bg-surface px-2 py-1 text-xs text-fg focus:border-primary focus:outline-none">${options}</select>
                            </div>`;
                    }

                    card.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-medium leading-snug ${tone.tx}">${esc(a.subject_name)}</p>
                            <span class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${done
                                ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                : 'bg-surface-muted text-fg-soft'}">${used}/${a.weekly_jp_target} JP</span>
                        </div>
                        <p class="mt-1 text-xs text-fg-muted">${esc(a.teacher_name)}</p>
                        ${selectHtml}`;

                    if (!done) {
                        card.addEventListener('dragstart', function (e) {
                            draggedAssignmentId = parseInt(this.dataset.assignmentId, 10);
                            const jpSelect = this.querySelector('.jp-select');
                            draggedJpCount = jpSelect ? parseInt(jpSelect.value, 10) : 1;
                            e.dataTransfer.effectAllowed = 'move';
                            e.dataTransfer.setData('text/plain', String(draggedAssignmentId));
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
                    tr.className = 'border-b border-line last:border-b-0';

                    if (slot.is_break) {
                        tr.className += ' bg-amber-500/5';
                        tr.innerHTML = `
                            <td class="border-r border-line px-3 py-2 font-medium text-amber-700 dark:text-amber-300">
                                <div>${esc(slot.label)}</div>
                                <div class="text-[11px] opacity-75">${slot.start_time} - ${slot.end_time}</div>
                            </td>
                            <td colspan="${Object.keys(days).length}" class="px-3 py-2 text-center text-[11px] font-medium uppercase tracking-wider text-amber-700 dark:text-amber-300">${esc(slot.label)}</td>`;
                        tbody.appendChild(tr);
                        return;
                    }

                    const timeTd = document.createElement('td');
                    timeTd.className = 'border-r border-line bg-surface-muted/50 px-3 py-2.5';
                    timeTd.innerHTML = `
                        <div class="font-semibold text-fg">${esc(slot.label)}</div>
                        <div class="text-[11px] text-fg-muted">${slot.start_time} - ${slot.end_time}</div>`;
                    tr.appendChild(timeTd);

                    Object.keys(days).forEach(dayKey => {
                        const dayNum = parseInt(dayKey, 10);

                        const matched = draftSchedules.find(item =>
                            item.day_of_week === dayNum && getScheduleSlotIds(item).includes(slot.id));

                        if (!matched) {
                            const td = document.createElement('td');
                            td.className = 'h-16 border-r border-line p-1.5 align-top transition-colors last:border-r-0';
                            td.addEventListener('dragover', function (e) { e.preventDefault(); this.classList.add('bg-primary/10'); });
                            td.addEventListener('dragleave', function () { this.classList.remove('bg-primary/10'); });
                            td.addEventListener('drop', function (e) {
                                e.preventDefault();
                                this.classList.remove('bg-primary/10');
                                handleDrop(dayNum, slot.id);
                            });
                            tr.appendChild(td);
                            return;
                        }

                        const prevSlot = slotIndex > 0 ? slots[slotIndex - 1] : null;
                        const isSegmentStart = matched.start_slot_id === slot.id || (prevSlot && prevSlot.is_break);
                        if (!isSegmentStart) return;

                        const coveredIds = getScheduleSlotIds(matched);
                        let span = 0;
                        for (let i = slotIndex; i < slots.length; i++) {
                            if (slots[i].is_break || !coveredIds.includes(slots[i].id)) break;
                            span++;
                        }
                        span = Math.max(1, span);

                        const assignment = assignmentsById[matched.teaching_assignment_id];
                        const tone = toneOf(matched.teaching_assignment_id);
                        const endSlotId = coveredIds[coveredIds.length - 1];
                        const startLabel = slotsById[matched.start_slot_id]?.label || '';
                        const endLabel = slotsById[endSlotId]?.label || '';

                        const td = document.createElement('td');
                        td.setAttribute('rowspan', span);
                        td.className = 'h-16 border-r border-line p-1.5 align-top last:border-r-0';
                        td.innerHTML = `
                            <div class="relative flex h-full min-h-[52px] flex-col justify-between rounded-lg border p-2 ${tone.bg} ${tone.bd}">
                                <button type="button" data-uid="${matched.uid}" title="Hapus dari jadwal" aria-label="Hapus dari jadwal"
                                        class="remove-draft-btn absolute right-1 top-1 flex h-5 w-5 cursor-pointer items-center justify-center rounded-md text-fg-muted hover:bg-surface hover:text-red-600">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                </button>
                                <div>
                                    <p class="pr-5 text-xs font-semibold leading-tight ${tone.tx}">${esc(assignment?.subject_name || '-')}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-fg-soft">${esc(assignment?.teacher_name || '-')}</p>
                                </div>
                                <p class="mt-1 text-[10px] text-fg-muted">${esc(startLabel)} - ${esc(endLabel)}</p>
                            </div>`;

                        td.querySelector('.remove-draft-btn').addEventListener('click', function () {
                            draftSchedules = draftSchedules.filter(s => s.uid !== this.dataset.uid);
                            setDirty(true);
                            renderAssignments();
                            renderTimetable();
                        });

                        tr.appendChild(td);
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
                    Swal.fire({ icon: 'warning', title: 'Slot tidak cukup', text: 'Sisa slot jam pelajaran di hari ini tidak mencukupi.' });
                    return;
                }

                const overlap = draftSchedules.some(item => {
                    if (item.day_of_week !== dayNum) return false;
                    const existing = getScheduleSlotIds(item);
                    return candidateSlotIds.some(id => existing.includes(id));
                });

                if (overlap) {
                    Swal.fire({ icon: 'warning', title: 'Slot terisi', text: 'Slot waktu tersebut sudah terisi di kelas ini.' });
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
                setDirty(true);
                renderAssignments();
                renderTimetable();
            }

            document.getElementById('save-schedule-btn').addEventListener('click', async function () {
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
                        Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: data.message || 'Terjadi kesalahan saat menyimpan jadwal.' });
                        return;
                    }

                    setDirty(false);
                    Swal.fire({ icon: 'success', title: 'Jadwal tersimpan', text: data.message || 'Jadwal pelajaran berhasil disimpan.', confirmButtonText: 'OK' });
                } catch (err) {
                    console.error(err);
                    Swal.fire({ icon: 'error', title: 'Gangguan jaringan', text: 'Jadwal belum tersimpan. Coba lagi.' });
                } finally {
                    btn.disabled = false;
                }
            });

            renderAssignments();
            renderTimetable();
        });
    </script>
</x-layout.main>