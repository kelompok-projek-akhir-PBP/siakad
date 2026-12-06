@use('App\Support\ClassroomName')

<x-layout.main :title="$task->title">
    <div class="mx-auto max-w-3xl">

        <header class="mb-5">
            <h1 class="text-xl font-semibold tracking-tight text-fg">{{ $task->title }}</h1>
            <p class="mt-1 text-sm text-fg-muted">{{ $room->subject->name }} ({{ ClassroomName::of($room->classroom) }})</p>
        </header>

        <div id="storage-warning" class="mb-4 hidden">
            <x-ui.alert type="warning" title="Penyimpanan di perangkat ini tidak tersedia">
                Jawabanmu hanya dikirim ke server tiap 1 menit. Jangan tutup atau muat ulang halaman ini sebelum selesai.
            </x-ui.alert>
        </div>

        {{-- Daftar soal --}}
        <x-ui.card class="mb-4">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <h2 class="text-[15px] font-semibold tracking-tight text-fg">Daftar soal</h2>
                <p class="text-xs text-fg-soft">
                    Tenggat {{ $task->due_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}
                    <span id="countdown" class="font-medium text-amber-600 dark:text-amber-400"></span>
                </p>
            </div>

            <div id="nav-grid" class="mt-4 grid max-h-44 grid-cols-[repeat(auto-fill,minmax(2.5rem,1fr))] gap-2 overflow-y-auto p-1.5"></div>

            <p id="save-status" class="mt-3 min-h-4 text-xs text-fg-muted"></p>

            <div class="mt-3 grid grid-cols-[1fr_auto_1fr] items-center gap-2 border-t border-line pt-4">
                <button type="button" id="btn-prev"
                        class="inline-flex items-center gap-1.5 justify-self-start rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm font-medium text-fg shadow-xs transition-colors hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:cursor-not-allowed disabled:opacity-50 sm:px-4">
                    <x-lucide-chevron-left class="h-4 w-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                    <span class="sm:hidden">Kembali</span>
                </button>

                <button type="button" id="btn-flag" aria-pressed="false">
                    <x-lucide-flag class="h-4 w-4" />
                    <span>Ragu-ragu</span>
                </button>

                <button type="button" id="btn-next"
                        class="inline-flex items-center gap-1.5 justify-self-end rounded-lg bg-primary px-3 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#117ec2] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 sm:px-4">
                    <span id="next-long" class="hidden sm:inline">Selanjutnya</span>
                    <span id="next-short" class="sm:hidden">Lanjut</span>
                    <x-lucide-chevron-right class="h-4 w-4" />
                </button>
            </div>
        </x-ui.card>

        {{-- Soal --}}
        <x-ui.card>
            <p class="text-sm text-fg-muted">
                Soal <span id="q-number" class="font-semibold text-fg"></span> dari <span id="q-total" class="font-semibold text-fg"></span>
            </p>

            <p id="q-text" class="mt-3 whitespace-pre-line text-base leading-relaxed text-fg"></p>

            <div id="q-options" class="mt-5 space-y-2.5" role="radiogroup"></div>

            <button type="button" id="clear-choice" class="mt-3 text-xs font-medium text-fg-muted hover:text-fg hover:underline">
                Hapus pilihan
            </button>
        </x-ui.card>
    </div>

    {{-- Ringkasan sebelum mengumpulkan --}}
    <dialog id="review" class="m-auto w-[calc(100%-1.5rem)] max-w-3xl rounded-2xl border border-line bg-surface p-0 text-fg shadow-2xl backdrop:bg-slate-950/50">
        <div class="flex h-[85dvh] max-h-[46rem] flex-col overflow-hidden rounded-2xl">
            <div class="border-b border-line px-4 py-4 sm:px-6">
                <h2 class="text-base font-semibold text-fg">Periksa jawabanmu</h2>
                <p class="mt-1 text-sm text-fg-muted">Setelah dikumpulkan, jawaban tidak bisa diubah lagi.</p>
                <div id="review-notes" class="mt-3 space-y-1 text-sm"></div>
                <div id="review-filters" class="mt-4 inline-flex gap-1 rounded-lg border border-line p-0.5 text-xs">
                    <button type="button" data-filter="all">Semua</button>
                    <button type="button" data-filter="unanswered">Belum dijawab</button>
                    <button type="button" data-filter="flagged">Ragu-ragu</button>
                </div>
            </div>

            <div id="review-list" class="flex-1 space-y-3 overflow-y-auto px-4 py-4 sm:px-6"></div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line bg-surface-muted/60 px-4 py-3.5 sm:px-6">
                <x-ui.button id="review-back" variant="outline">Kembali mengerjakan</x-ui.button>
                <x-ui.button id="review-submit">Kumpulkan sekarang</x-ui.button>
            </div>
        </div>
    </dialog>

    <form id="submit-form" action="{{ route('lms.tasks.submit', $task) }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">
    </form>

    <script>
        (function () {
            const QUESTIONS = @json($questions);
            const SERVER_DRAFT = @json($draft);
            const CFG = {
                version: @json($version),
                saveUrl: @json(route('lms.tasks.save', $task)),
                taskUrl: @json(route('lms.tasks.show', $task)),
                loginUrl: @json(route('login')),
                userId: @json(auth()->id()),
                taskId: {{ $task->id }},
                remaining: {{ (int) $remainingSeconds }},
                interval: 60000,
                jitter: 5000,
            };

            const $ = id => document.getElementById(id);
            const el = (tag, cls, text) => {
                const node = document.createElement(tag);
                if (cls) node.className = cls;
                if (text !== undefined) node.textContent = text;
                return node;
            };

            const total = QUESTIONS.length;
            const LETTERS = 'ABCDEFGH';
            const qIndexById = {};
            QUESTIONS.forEach((q, i) => { qIndexById[q.id] = i; });

            const OPTION_BASE = 'flex w-full cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 text-left text-sm transition-colors';
            const OPTION_ON = 'border-primary bg-primary/10 text-fg';
            const OPTION_OFF = 'border-line-strong bg-surface text-fg-soft hover:border-primary/50 hover:bg-surface-muted';
            const CHIP_BASE = 'flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-semibold';
            const CHIP_SM = 'flex h-5 w-5 shrink-0 items-center justify-center rounded text-[11px] font-semibold';
            const CHIP_ON = 'bg-primary text-white';
            const CHIP_OFF = 'bg-surface-muted text-fg-muted';
            const NAV_BASE = 'relative h-9 w-full cursor-pointer rounded-lg border text-sm font-medium transition-colors';
            const NAV_FLAG = 'border-amber-500 bg-amber-500/15 text-amber-700 dark:text-amber-300';
            const NAV_DONE = 'border-primary/40 bg-primary/10 text-primary dark:text-primary-light';
            const NAV_TODO = 'border-line-strong bg-surface text-fg-soft hover:bg-surface-muted';
            const NAV_NOW = 'ring-2 ring-primary ring-offset-2 ring-offset-surface';
            const DOT = 'absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-primary ring-2 ring-surface';
            const FLAG_BASE = 'inline-flex items-center justify-center gap-1.5 rounded-lg border px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/50 sm:px-4';
            const FLAG_OFF = FLAG_BASE + ' border-line-strong bg-surface text-fg-soft hover:bg-surface-muted';
            const FLAG_ON = FLAG_BASE + ' border-amber-500 bg-amber-500/15 text-amber-700 hover:bg-amber-500/25 dark:text-amber-300';
            const FILTER_ON = 'rounded-md bg-primary px-3 py-1.5 font-medium text-white';
            const FILTER_OFF = 'rounded-md px-3 py-1.5 font-medium text-fg-soft hover:bg-surface-muted';
            const BADGE_WARN = 'rounded-md bg-amber-500/10 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-inset ring-amber-600/25 dark:text-amber-400';

            const KEY_PREFIX = 'lms-task-' + CFG.userId + '-' + CFG.taskId + '-';
            const KEY = KEY_PREFIX + CFG.version;
            const csrf = document.querySelector('#submit-form input[name=_token]').value;

            let storageOk = true;
            try {
                localStorage.setItem('__lms_test', '1');
                localStorage.removeItem('__lms_test');
            } catch (e) {
                storageOk = false;
                $('storage-warning').classList.remove('hidden');
            }

            if (storageOk) {
                Object.keys(localStorage).forEach(k => {
                    if (k.startsWith(KEY_PREFIX) && k !== KEY) localStorage.removeItem(k);
                });
            }

            const validOptions = {};
            QUESTIONS.forEach(q => { validOptions[q.id] = new Set(q.options.map(o => o.id)); });

            function clean(raw) {
                const out = { answers: {}, flags: {}, index: 0, updatedAt: 0 };
                if (!raw || typeof raw !== 'object') return out;

                const answers = raw.answers && !Array.isArray(raw.answers) ? raw.answers : {};
                Object.keys(answers).forEach(qid => {
                    const optionId = Number(answers[qid]);
                    if (validOptions[qid] && validOptions[qid].has(optionId)) out.answers[qid] = optionId;
                });

                const flags = Array.isArray(raw.flags)
                    ? raw.flags
                    : Object.keys(raw.flags || {}).filter(k => raw.flags[k]);
                flags.forEach(qid => { if (validOptions[qid]) out.flags[qid] = true; });

                out.index = Math.min(Math.max(Number(raw.index) || 0, 0), total - 1);
                out.updatedAt = Number(raw.updatedAt) || 0;
                return out;
            }

            function readLocal() {
                if (!storageOk) return null;
                try { return JSON.parse(localStorage.getItem(KEY)); } catch (e) { return null; }
            }

            function writeLocal() {
                if (!storageOk) return;
                try {
                    localStorage.setItem(KEY, JSON.stringify(state));
                } catch (e) {
                    storageOk = false;
                    $('storage-warning').classList.remove('hidden');
                }
            }

            let writeTimer = null;
            function scheduleWrite() {
                if (!storageOk || writeTimer) return;
                writeTimer = setTimeout(() => { writeTimer = null; writeLocal(); }, 250);
            }
            function writeNow() {
                if (writeTimer) { clearTimeout(writeTimer); writeTimer = null; }
                writeLocal();
            }

            const local = clean(readLocal());
            const server = SERVER_DRAFT
                ? clean({ answers: SERVER_DRAFT.answers, flags: SERVER_DRAFT.flags, updatedAt: SERVER_DRAFT.updated_at })
                : null;

            let state = (server && server.updatedAt > local.updatedAt)
                ? Object.assign(server, { index: local.index })
                : local;

            let dirty = state.updatedAt > (server ? server.updatedAt : 0);
            let saving = false;
            let failures = 0;
            let halted = false;
            let submitting = false;
            let allowLeave = false;
            let endAt = Date.now() + CFG.remaining * 1000;

            let lastStatus = '';
            function setStatus(text, tone) {
                const key = tone + '|' + text;
                if (key === lastStatus) return;
                lastStatus = key;
                const node = $('save-status');
                node.textContent = text;
                node.className = 'mt-3 min-h-4 text-xs ' + (tone === 'warn'
                    ? 'text-amber-600 dark:text-amber-400'
                    : (tone === 'ok' ? 'text-emerald-600 dark:text-emerald-400' : 'text-fg-muted'));
            }

            function savedAtLabel() {
                return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            }

            function touch() {
                state.updatedAt = Date.now();
                dirty = true;
                scheduleWrite();
                setStatus(storageOk
                    ? 'Tersimpan di perangkat, belum dikirim ke server'
                    : 'Belum tersimpan di perangkat, dikirim ke server sebentar lagi', 'muted');
            }

            function counts() {
                let answered = 0;
                let flagged = 0;
                QUESTIONS.forEach(q => {
                    if (state.answers[q.id] !== undefined) answered++;
                    if (state.flags[q.id]) flagged++;
                });
                return { answered, flagged, unanswered: total - answered };
            }

            const navButtons = [];

            function paintNav(i) {
                const button = navButtons[i];
                if (!button) return;

                const q = QUESTIONS[i];
                const answered = state.answers[q.id] !== undefined;
                const flagged = !!state.flags[q.id];

                button.className = NAV_BASE + ' ' + (flagged ? NAV_FLAG : (answered ? NAV_DONE : NAV_TODO)) + (i === state.index ? ' ' + NAV_NOW : '');
                button.setAttribute('aria-label', 'Soal ' + (i + 1) + (answered ? ', sudah dijawab' : ', belum dijawab') + (flagged ? ', ragu-ragu' : ''));
                button.setAttribute('aria-current', i === state.index ? 'step' : 'false');

                const dot = button.querySelector('[data-dot]');
                const wantDot = answered && flagged;
                if (wantDot && !dot) {
                    const mark = el('span', DOT);
                    mark.dataset.dot = '1';
                    button.appendChild(mark);
                } else if (!wantDot && dot) {
                    dot.remove();
                }
            }

            function buildNav() {
                const grid = $('nav-grid');
                QUESTIONS.forEach((q, i) => {
                    const button = el('button', NAV_BASE, String(i + 1));
                    button.type = 'button';
                    button.dataset.i = String(i);
                    navButtons.push(button);
                    grid.appendChild(button);
                    paintNav(i);
                });
                grid.addEventListener('click', e => {
                    const button = e.target.closest('button[data-i]');
                    if (button) go(Number(button.dataset.i));
                });
            }

            function ensureNavVisible() {
                const grid = $('nav-grid');
                const button = navButtons[state.index];
                if (!button) return;
                const g = grid.getBoundingClientRect();
                const r = button.getBoundingClientRect();
                if (r.top < g.top) grid.scrollTop -= (g.top - r.top) + 6;
                else if (r.bottom > g.bottom) grid.scrollTop += (r.bottom - g.bottom) + 6;
            }

            let optionButtons = [];

            function paintOptions() {
                const q = QUESTIONS[state.index];
                const chosen = state.answers[q.id];
                optionButtons.forEach(o => {
                    const on = chosen === o.id;
                    o.button.className = OPTION_BASE + ' ' + (on ? OPTION_ON : OPTION_OFF);
                    o.chip.className = CHIP_BASE + ' ' + (on ? CHIP_ON : CHIP_OFF);
                    o.button.setAttribute('aria-checked', on ? 'true' : 'false');
                });
                $('clear-choice').classList.toggle('invisible', chosen === undefined);
            }

            function paintControls() {
                const q = QUESTIONS[state.index];
                const flagged = !!state.flags[q.id];
                const last = state.index === total - 1;

                $('btn-flag').className = flagged ? FLAG_ON : FLAG_OFF;
                $('btn-flag').setAttribute('aria-pressed', flagged ? 'true' : 'false');
                $('btn-prev').disabled = state.index === 0;
                $('next-long').textContent = last ? 'Periksa jawaban' : 'Selanjutnya';
                $('next-short').textContent = last ? 'Periksa' : 'Lanjut';
            }

            function renderQuestion() {
                const q = QUESTIONS[state.index];
                $('q-number').textContent = state.index + 1;
                $('q-total').textContent = total;
                $('q-text').textContent = q.text;

                const wrap = $('q-options');
                wrap.replaceChildren();
                optionButtons = q.options.map((option, i) => {
                    const button = el('button', OPTION_BASE);
                    button.type = 'button';
                    button.setAttribute('role', 'radio');
                    button.dataset.optionId = String(option.id);

                    const chip = el('span', CHIP_BASE, LETTERS[i]);
                    const label = el('span', 'min-w-0 flex-1 whitespace-pre-line pt-0.5 leading-relaxed', option.text);
                    button.append(chip, label);
                    wrap.appendChild(button);
                    return { button, chip, id: option.id };
                });

                paintOptions();
                paintControls();
            }

            function choose(qid, optionId) {
                if (state.answers[qid] === optionId) return;
                state.answers[qid] = optionId;
                touch();
                paintOptions();
                paintNav(qIndexById[qid]);
            }

            function clearChoice() {
                const q = QUESTIONS[state.index];
                if (state.answers[q.id] === undefined) return;
                delete state.answers[q.id];
                touch();
                paintOptions();
                paintNav(state.index);
            }

            function toggleFlag() {
                const q = QUESTIONS[state.index];
                if (state.flags[q.id]) delete state.flags[q.id]; else state.flags[q.id] = true;
                touch();
                paintControls();
                paintNav(state.index);
            }

            function go(index) {
                const next = Math.min(Math.max(index, 0), total - 1);
                if (next === state.index) return;
                const previous = state.index;
                state.index = next;
                scheduleWrite();
                renderQuestion();
                paintNav(previous);
                paintNav(next);
                ensureNavVisible();
            }

            const reviewDialog = $('review');
            let reviewFilter = 'all';

            function renderReview() {
                const c = counts();

                const notes = $('review-notes');
                notes.replaceChildren();
                if (c.unanswered > 0) {
                    notes.appendChild(el('p', 'text-amber-700 dark:text-amber-400', 'Ada ' + c.unanswered + ' soal yang belum dijawab. Soal yang tidak dijawab dianggap salah.'));
                }
                if (c.flagged > 0) {
                    notes.appendChild(el('p', 'text-amber-700 dark:text-amber-400', 'Ada ' + c.flagged + ' soal yang kamu tandai ragu-ragu. Pastikan jawabannya sudah yakin.'));
                }
                if (c.unanswered === 0 && c.flagged === 0) {
                    notes.appendChild(el('p', 'text-emerald-700 dark:text-emerald-400', 'Semua soal sudah dijawab dan tidak ada yang ragu-ragu.'));
                }

                document.querySelectorAll('#review-filters button').forEach(button => {
                    button.className = button.dataset.filter === reviewFilter ? FILTER_ON : FILTER_OFF;
                });

                const host = $('review-list');
                host.replaceChildren();

                QUESTIONS.forEach((q, i) => {
                    const answered = state.answers[q.id] !== undefined;
                    const flagged = !!state.flags[q.id];
                    if (reviewFilter === 'unanswered' && answered) return;
                    if (reviewFilter === 'flagged' && !flagged) return;

                    const card = el('div', 'rounded-xl border p-4 ' + ((!answered || flagged) ? 'border-amber-500/50' : 'border-line') + (!answered ? ' bg-amber-500/5' : ''));

                    const head = el('div', 'flex flex-wrap items-center gap-2');
                    head.appendChild(el('span', 'text-sm font-semibold text-fg', 'Soal ' + (i + 1)));
                    if (!answered) head.appendChild(el('span', BADGE_WARN, 'Belum dijawab'));
                    if (flagged) head.appendChild(el('span', BADGE_WARN, 'Ragu-ragu'));

                    const edit = el('button', 'ml-auto text-xs font-medium text-primary hover:underline dark:text-primary-light', 'Ubah jawaban');
                    edit.type = 'button';
                    edit.dataset.go = String(i);
                    head.appendChild(edit);
                    card.appendChild(head);

                    card.appendChild(el('p', 'mt-2 whitespace-pre-line text-sm text-fg', q.text));

                    const list = el('div', 'mt-3 space-y-1.5');
                    q.options.forEach((option, j) => {
                        const chosen = state.answers[q.id] === option.id;
                        const row = el('div', 'flex items-start gap-2.5 rounded-lg border px-3 py-2 text-sm ' + (chosen ? 'border-primary bg-primary/10 text-fg' : 'border-transparent text-fg-soft'));
                        row.appendChild(el('span', CHIP_SM + ' ' + (chosen ? CHIP_ON : CHIP_OFF), LETTERS[j]));
                        row.appendChild(el('span', 'min-w-0 flex-1 whitespace-pre-line', option.text));
                        if (chosen) row.appendChild(el('span', 'shrink-0 text-xs font-medium text-primary dark:text-primary-light', 'Pilihanmu'));
                        list.appendChild(row);
                    });
                    card.appendChild(list);
                    host.appendChild(card);
                });

                if (host.children.length === 0) {
                    host.appendChild(el('p', 'py-16 text-center text-sm text-fg-muted', 'Tidak ada soal di sini.'));
                }
            }

            function openReview() {
                writeNow();
                renderReview();
                reviewDialog.showModal();
            }

            function submitAll() {
                if (submitting || halted) return;
                submitting = true;
                allowLeave = true;

                const form = $('submit-form');
                QUESTIONS.forEach(q => {
                    if (state.answers[q.id] === undefined) return;
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'answers[' + q.id + ']';
                    input.value = state.answers[q.id];
                    form.appendChild(input);
                });

                $('review-submit').disabled = true;
                $('review-back').disabled = true;
                $('review-submit').textContent = 'Mengumpulkan...';
                form.submit();
            }

            function alertThenGo(title, text, url, reload) {
                const finish = () => { if (reload) window.location.reload(); else window.location.href = url; };

                if (typeof Swal === 'undefined') {
                    alert(title + '\n' + text);
                    finish();
                    return;
                }
                Swal.fire({
                    title: title,
                    text: text,
                    icon: 'warning',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    confirmButtonText: 'OK',
                }).then(finish);
            }

            function halt(title, text, url) {
                if (halted) return;
                halted = true;
                allowLeave = true;
                if (reviewDialog.open) reviewDialog.close();
                alertThenGo(title, text, url, false);
            }

            function versionChanged() {
                if (halted) return;
                halted = true;
                allowLeave = true;
                try { localStorage.removeItem(KEY); } catch (e) { /* abaikan */ }
                if (reviewDialog.open) reviewDialog.close();
                alertThenGo('Soal diperbarui', 'Guru mengubah soal tugas ini, jadi jawaban sebelumnya tidak bisa dipakai. Halaman akan dimuat ulang.', CFG.taskUrl, true);
            }

            function handleStatus(data) {
                if (typeof data.remaining_seconds === 'number') {
                    endAt = Date.now() + data.remaining_seconds * 1000;
                }

                switch (data.status) {
                    case 'ok':
                        return true;
                    case 'closed':
                        halt('Tenggat sudah lewat', 'Tugas ini tidak bisa dikumpulkan lagi. Hubungi gurumu kalau kamu perlu waktu tambahan.', CFG.taskUrl);
                        break;
                    case 'submitted':
                        halt('Tugas sudah dikumpulkan', 'Jawabanmu sudah tercatat.', CFG.taskUrl);
                        break;
                    case 'hidden':
                        halt('Tugas disembunyikan guru', 'Tugas ini disembunyikan untuk sementara. Jawabanmu tetap tersimpan.', CFG.taskUrl);
                        break;
                    case 'version':
                        versionChanged();
                        break;
                }
                return false;
            }

            async function flush() {
                if (halted || submitting || saving || !dirty) return;
                saving = true;
                const sentAt = state.updatedAt;

                try {
                    const response = await fetch(CFG.saveUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            version: CFG.version,
                            answers: state.answers,
                            flags: Object.keys(state.flags).map(Number),
                            updated_at: sentAt,
                        }),
                    });

                    if (response.status === 401 || response.status === 419) {
                        halt('Sesi login berakhir', 'Login lagi untuk melanjutkan. Jawabanmu masih tersimpan di perangkat ini.', CFG.loginUrl);
                        return;
                    }
                    if (!response.ok) throw new Error('HTTP ' + response.status);

                    const data = await response.json();
                    failures = 0;

                    if (handleStatus(data) && state.updatedAt === sentAt) {
                        dirty = false;
                        setStatus('Tersimpan di server pukul ' + savedAtLabel(), 'ok');
                    }
                } catch (e) {
                    failures++;
                    setStatus('Belum terkirim ke server, mencoba lagi...', 'warn');
                } finally {
                    saving = false;
                }
            }

            function scheduleNext(first) {
                if (halted) return;
                let delay;

                if (failures > 0) {
                    delay = Math.min(30000, 1000 * Math.pow(2, failures)) + Math.random() * 2000;
                } else if (first) {
                    delay = 3000 + Math.random() * 12000;
                } else {
                    delay = CFG.interval + (Math.random() * 2 - 1) * CFG.jitter;
                }

                setTimeout(async () => {
                    await flush();
                    scheduleNext(false);
                }, delay);
            }

            let lastCountdown = null;
            function loopCountdown() {
                if (halted) return;
                const left = Math.round((endAt - Date.now()) / 1000);

                if (left <= 0) {
                    if (!submitting) {
                        halt('Tenggat sudah lewat', 'Tugas ini tidak bisa dikumpulkan lagi. Hubungi gurumu kalau kamu perlu waktu tambahan.', CFG.taskUrl);
                    }
                    return;
                }

                let text = '';
                if (left <= 1800) {
                    text = '(sisa ' + (left >= 60 ? Math.ceil(left / 60) + ' menit' : left + ' detik') + ')';
                }
                if (text !== lastCountdown) {
                    lastCountdown = text;
                    $('countdown').textContent = text;
                }

                setTimeout(loopCountdown, left > 1860 ? 15000 : 1000);
            }

            $('btn-prev').addEventListener('click', () => go(state.index - 1));
            $('btn-next').addEventListener('click', () => {
                if (state.index === total - 1) openReview(); else go(state.index + 1);
            });
            $('btn-flag').addEventListener('click', toggleFlag);
            $('clear-choice').addEventListener('click', clearChoice);
            $('review-back').addEventListener('click', () => reviewDialog.close());
            $('review-submit').addEventListener('click', submitAll);

            $('q-options').addEventListener('click', e => {
                const button = e.target.closest('button[data-option-id]');
                if (button) choose(QUESTIONS[state.index].id, Number(button.dataset.optionId));
            });

            $('review-list').addEventListener('click', e => {
                const button = e.target.closest('button[data-go]');
                if (!button) return;
                reviewDialog.close();
                go(Number(button.dataset.go));
            });

            document.querySelectorAll('#review-filters button').forEach(button => {
                button.addEventListener('click', () => { reviewFilter = button.dataset.filter; renderReview(); });
            });

            reviewDialog.addEventListener('click', e => { if (e.target === reviewDialog) reviewDialog.close(); });

            document.addEventListener('keydown', e => {
                if (reviewDialog.open || e.ctrlKey || e.metaKey || e.altKey || halted) return;

                if (e.key === 'ArrowRight') {
                    go(state.index + 1);
                } else if (e.key === 'ArrowLeft') {
                    go(state.index - 1);
                } else if (e.key.length === 1) {
                    const q = QUESTIONS[state.index];
                    const i = 'abcdefgh'.indexOf(e.key.toLowerCase());
                    if (i >= 0 && i < q.options.length) choose(q.id, q.options[i].id);
                }
            });

            window.addEventListener('storage', e => {
                if (e.key !== KEY || !e.newValue) return;
                try {
                    const incoming = clean(JSON.parse(e.newValue));
                    if (incoming.updatedAt > state.updatedAt) {
                        state = Object.assign(incoming, { index: state.index });
                        dirty = true;
                        renderQuestion();
                        QUESTIONS.forEach((q, i) => paintNav(i));
                    }
                } catch (err) {  }
            });

            window.addEventListener('pagehide', writeNow);
            document.addEventListener('visibilitychange', () => { if (document.hidden) writeNow(); });

            window.addEventListener('beforeunload', e => {
                if (!allowLeave && !storageOk && dirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            buildNav();
            renderQuestion();
            ensureNavVisible();
            if (counts().answered > 0 || Object.keys(state.flags).length > 0) {
                setStatus('Jawaban sebelumnya dipulihkan', 'ok');
            }
            loopCountdown();
            scheduleNext(true);
        })();
    </script>
</x-layout.main>