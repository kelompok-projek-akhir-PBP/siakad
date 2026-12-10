@php
    $payload = $questions->map(fn ($question) => [
        'id' => $question->id,
        'text' => $question->question_text,
        'options' => $question->options
            ->map(fn ($option) => ['id' => $option->id, 'text' => $option->option_text])
            ->values()
            ->all(),
    ])->values()->all();
@endphp

<x-layout.app :title="$exam->title">
    <div class="min-h-screen bg-canvas font-sans">

        {{-- Bilah atas: judul, sisa waktu, peringatan --}}
        <header class="sticky top-0 z-30 border-b border-line bg-surface shadow-xs">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-white sm:flex">
                        <x-lucide-graduation-cap class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-fg">{{ $exam->title }}</p>
                        <p class="truncate text-xs text-fg-muted">{{ $exam->subject->name }}, {{ $questions->count() }} soal</p>
                    </div>
                </div>

                <div class="shrink-0 text-right">
                    <p class="text-[11px] text-fg-muted">Sisa waktu</p>
                    <p id="timer" class="font-mono text-xl font-semibold leading-tight text-primary dark:text-primary-light">--:--</p>
                    <p id="warning-label" class="text-[11px] text-fg-muted"></p>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-3xl p-4 sm:p-6">
            <div id="storage-warning" class="mb-4 hidden">
                <x-ui.alert type="warning" title="Penyimpanan di perangkat ini tidak tersedia">
                    Jawabanmu hanya dikirim ke server tiap 1 menit. Jangan tutup atau muat ulang halaman ini sebelum selesai.
                </x-ui.alert>
            </div>

            {{-- Daftar soal --}}
            <x-ui.card class="mb-4">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                    <h2 class="text-[15px] font-semibold tracking-tight text-fg">Daftar soal</h2>
                    <p class="text-xs text-fg-soft">Ujian ditutup {{ $exam->close_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</p>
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
        </main>

        {{-- Penutup layar: awal ujian dan setiap kali ada pelanggaran --}}
        <div id="overlay" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950 p-4">
            <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-6 shadow-xl">
                <span id="overlay-icon" class="mx-auto flex h-12 w-12 items-center justify-center rounded-full">
                    <span id="icon-start"><x-lucide-shield-check class="h-6 w-6" /></span>
                    <span id="icon-warn" class="hidden"><x-lucide-ban class="h-6 w-6" /></span>
                </span>

                <h2 id="overlay-title" class="mt-4 text-center text-lg font-semibold text-fg"></h2>

                <ul id="overlay-rules" class="mt-3 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-fg-soft">
                    <li id="rule-fullscreen"></li>
                    <li>Pindah tab atau keluar dari layar penuh dicatat sebagai pelanggaran. Setiap {{ $warningLimit }} pelanggaran, kamu dikeluarkan dari sesi dan perlu memasukkan token lagi.</li>
                    <li>Waktu terus berjalan sampai ujian ditutup, termasuk saat kamu dikeluarkan atau terputus.</li>
                    <li>Jawaban tersimpan otomatis. Hanya ada satu kesempatan.</li>
                </ul>
                <p id="overlay-text" class="mt-3 hidden text-sm leading-relaxed text-fg-soft"></p>

                <p id="overlay-hint" class="mt-3 hidden text-xs text-red-600 dark:text-red-400"></p>

                <button type="button" id="overlay-btn"
                        class="mt-5 w-full cursor-pointer rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-[#117ec2]">
                </button>
            </div>
        </div>

        {{-- Ringkasan sebelum mengumpulkan --}}
        <dialog id="review" class="m-auto w-[calc(100%-1.5rem)] max-w-3xl rounded-2xl border border-line bg-surface p-0 text-fg shadow-2xl backdrop:bg-slate-950/50">
            <div class="flex h-[85dvh] max-h-[46rem] flex-col overflow-hidden rounded-2xl">
                <div class="border-b border-line px-4 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-fg">Periksa jawabanmu</h2>
                    <p class="mt-1 text-sm text-fg-muted">
                        Setelah dikumpulkan, jawaban tidak bisa diubah lagi. Sisa waktu
                        <span id="review-timer" class="font-mono font-semibold text-fg"></span>
                    </p>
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

        <form id="submit-form" action="{{ route('cbt.exams.submit', $exam) }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="auto" id="auto-input" value="0">
        </form>
    </div>

    <script>
        (function () {
            const QUESTIONS = @json($payload);
            const SERVER = @json($saved);
            const CFG = {
                saveUrl: @json(route('cbt.exams.save', $exam)),
                violationUrl: @json(route('cbt.exams.violation', $exam)),
                showUrl: @json(route('cbt.exams.show', $exam)),
                indexUrl: @json(route('cbt.exams.index')),
                storageKey: 'cbt-v2-{{ $exam->id }}-{{ auth()->id() }}-{{ $attemptId }}',
                interval: {{ (int) config('siakad.cbt.autosave_interval_seconds', 60) }} * 1000,
                jitter: 5000,
                limit: {{ (int) $warningLimit }},
            };

            const $ = id => document.getElementById(id);
            const el = (tag, cls, text) => {
                const node = document.createElement(tag);
                if (cls) node.className = cls;
                if (text !== undefined) node.textContent = text;
                return node;
            };
            const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

            const total = QUESTIONS.length;
            const LETTERS = 'ABCDEFGH';
            const qIndexById = {};
            const validOptions = {};
            QUESTIONS.forEach((q, i) => {
                qIndexById[q.id] = i;
                validOptions[q.id] = new Set(q.options.map(o => o.id));
            });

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
            const TIMER_BASE = 'font-mono text-xl font-semibold leading-tight ';

            const form = $('submit-form');
            const csrf = form.querySelector('input[name=_token]').value;
            const overlay = $('overlay');
            const reviewDialog = $('review');
            const fsSupported = !!document.documentElement.requestFullscreen;

            let storageOk = true;
            try {
                localStorage.setItem('__cbt_test', '1');
                localStorage.removeItem('__cbt_test');
            } catch (e) {
                storageOk = false;
                $('storage-warning').classList.remove('hidden');
            }

            const state = { answers: {}, flags: {}, index: 0 };

            (function restore() {
                let stored = null;
                if (storageOk) {
                    try { stored = JSON.parse(localStorage.getItem(CFG.storageKey)); } catch (e) { stored = null; }
                }

                if (stored && typeof stored === 'object') {
                    const answers = stored.answers && typeof stored.answers === 'object' ? stored.answers : {};
                    Object.keys(answers).forEach(qid => {
                        const record = answers[qid];
                        if (!validOptions[qid] || !record || typeof record !== 'object') return;
                        const option = record.o === null ? null : Number(record.o);
                        if (option !== null && !validOptions[qid].has(option)) return;
                        state.answers[qid] = { o: option, t: Number(record.t) || 0, sent: !!record.sent };
                    });

                    const flags = stored.flags && typeof stored.flags === 'object' ? stored.flags : {};
                    Object.keys(flags).forEach(qid => { if (validOptions[qid] && flags[qid]) state.flags[qid] = true; });

                    state.index = Math.min(Math.max(Number(stored.index) || 0, 0), Math.max(total - 1, 0));
                }

                Object.entries(SERVER).forEach(([qid, saved]) => {
                    if (!validOptions[qid] || !validOptions[qid].has(saved.option)) return;
                    const local = state.answers[qid];
                    if (!local || local.t < saved.at) {
                        state.answers[qid] = { o: saved.option, t: saved.at, sent: true };
                    }
                });
            })();

            let writeTimer = null;
            function writeNow() {
                if (writeTimer) { clearTimeout(writeTimer); writeTimer = null; }
                if (!storageOk) return;
                try {
                    localStorage.setItem(CFG.storageKey, JSON.stringify(state));
                } catch (e) {
                    storageOk = false;
                    $('storage-warning').classList.remove('hidden');
                }
            }
            function schedulePersist() {
                if (!storageOk || writeTimer) return;
                writeTimer = setTimeout(() => { writeTimer = null; writeNow(); }, 250);
            }
            writeNow();

            let endAt = Date.now() + {{ (int) $remainingSeconds }} * 1000;
            let warnings = {{ (int) $warnings }};
            let armed = false;
            let halted = false;
            let submitting = false;
            let allowLeave = false;
            let lastViolationAt = 0;
            let failures = 0;
            let flushing = false;

            const answerOf = qid => (state.answers[qid] && state.answers[qid].o !== null) ? state.answers[qid].o : null;

            function counts() {
                let answered = 0;
                let flagged = 0;
                QUESTIONS.forEach(q => {
                    if (answerOf(q.id) !== null) answered++;
                    if (state.flags[q.id]) flagged++;
                });
                return { answered, flagged, unanswered: total - answered };
            }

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

            function clockLabel() {
                return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            }

            function touch() {
                schedulePersist();
                setStatus(storageOk
                    ? 'Tersimpan di perangkat, belum dikirim ke server'
                    : 'Belum tersimpan di perangkat, dikirim ke server sebentar lagi', 'muted');
            }

            const navButtons = [];

            function paintNav(i) {
                const button = navButtons[i];
                if (!button) return;

                const q = QUESTIONS[i];
                const answered = answerOf(q.id) !== null;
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
                const chosen = answerOf(q.id);
                optionButtons.forEach(o => {
                    const on = chosen === o.id;
                    o.button.className = OPTION_BASE + ' ' + (on ? OPTION_ON : OPTION_OFF);
                    o.chip.className = CHIP_BASE + ' ' + (on ? CHIP_ON : CHIP_OFF);
                    o.button.setAttribute('aria-checked', on ? 'true' : 'false');
                });
                $('clear-choice').classList.toggle('invisible', chosen === null);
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
                if (answerOf(qid) === optionId) return;
                state.answers[qid] = { o: optionId, t: Date.now(), sent: false };
                touch();
                paintOptions();
                paintNav(qIndexById[qid]);
            }

            function clearChoice() {
                const q = QUESTIONS[state.index];
                if (answerOf(q.id) === null) return;
                state.answers[q.id] = { o: null, t: Date.now(), sent: false };
                touch();
                paintOptions();
                paintNav(state.index);
            }

            function toggleFlag() {
                const q = QUESTIONS[state.index];
                if (state.flags[q.id]) delete state.flags[q.id]; else state.flags[q.id] = true;
                schedulePersist();
                paintControls();
                paintNav(state.index);
            }

            function go(index) {
                const next = Math.min(Math.max(index, 0), total - 1);
                if (next === state.index) return;
                const previous = state.index;
                state.index = next;
                schedulePersist();
                renderQuestion();
                paintNav(previous);
                paintNav(next);
                ensureNavVisible();
            }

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
                    const chosenId = answerOf(q.id);
                    const answered = chosenId !== null;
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
                        const chosen = chosenId === option.id;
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

            function snapshot() {
                const snap = {};
                Object.keys(state.answers).forEach(qid => {
                    const a = state.answers[qid];
                    if (!a.sent) snap[qid] = { o: a.o, t: a.t };
                });
                return snap;
            }

            function answersOf(snap) {
                const out = {};
                Object.keys(snap).forEach(qid => { out[qid] = snap[qid].o; });
                return out;
            }

            function markSent(snap) {
                Object.keys(snap).forEach(qid => {
                    const a = state.answers[qid];
                    if (a && a.t === snap[qid].t) a.sent = true;
                });
                schedulePersist();
            }

            async function post(url, body) {
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify(body),
                });

                if (!res.ok) {
                    const error = new Error('HTTP ' + res.status);
                    error.status = res.status;
                    throw error;
                }

                return res.json();
            }

            function halt(title, text, url) {
                if (halted) return;
                halted = true;
                armed = false;
                allowLeave = true;

                if (document.fullscreenElement && document.exitFullscreen) {
                    document.exitFullscreen().catch(() => {});
                }

                if (reviewDialog.open) reviewDialog.close();
                overlay.classList.add('hidden');

                Swal.fire({
                    title: title,
                    text: text,
                    icon: 'warning',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    confirmButtonText: 'OK',
                }).then(() => { window.location.href = url; });
            }

            function sync(data) {
                if (typeof data.remaining_seconds === 'number') {
                    endAt = Date.now() + data.remaining_seconds * 1000;
                }

                switch (data.status) {
                    case 'ok':
                        return true;
                    case 'reset':
                        halt('Pengerjaan direset', 'Pengerjaanmu direset oleh admin. Masukkan token untuk memulai ulang dari awal.', CFG.showUrl);
                        break;
                    case 'stopped':
                        halt('Ujian dihentikan', 'Ujian ini dihentikan oleh admin. Jawaban yang sudah tersimpan tetap aman.', CFG.indexUrl);
                        break;
                    case 'closed':
                        halt('Waktu ujian telah berakhir', 'Jawabanmu dikumpulkan otomatis.', CFG.showUrl);
                        break;
                    case 'submitted':
                        halt('Ujian sudah dikumpulkan', 'Jawabanmu sudah tercatat.', CFG.showUrl);
                        break;
                    case 'locked':
                        halt('Kamu dikeluarkan dari sesi', 'Pelanggaran sudah mencapai batas. Hubungi pengawas, lalu masukkan token terbaru untuk melanjutkan.', CFG.showUrl);
                        break;
                }

                return false;
            }

            function sessionExpired() {
                halt('Sesi login berakhir', 'Silakan login kembali. Jawaban yang tersimpan di server tidak hilang.', CFG.showUrl);
            }

            async function flush() {
                if (halted || submitting || flushing) return;
                flushing = true;
                const snap = snapshot();

                try {
                    const data = await post(CFG.saveUrl, { answers: answersOf(snap) });
                    failures = 0;
                    markSent(snap);
                    if (sync(data) && Object.keys(snap).length > 0) {
                        setStatus('Tersimpan di server pukul ' + clockLabel(), 'ok');
                    }
                } catch (e) {
                    if (e.status === 401 || e.status === 419) {
                        sessionExpired();
                    } else {
                        failures++;
                        setStatus('Belum terkirim ke server, mencoba lagi...', 'warn');
                    }
                } finally {
                    flushing = false;
                }
            }

            function scheduleNext(first) {
                if (halted) return;
                let delay;

                if (first) {
                    delay = Math.random() * CFG.interval;
                } else if (failures > 0) {
                    delay = Math.min(30000, 1000 * Math.pow(2, failures)) + Math.random() * 2000;
                } else {
                    delay = CFG.interval + (Math.random() * 2 - 1) * CFG.jitter;
                }

                setTimeout(async () => {
                    await flush();
                    scheduleNext(false);
                }, delay);
            }

            function scheduleFinalSave() {
                const lead = (10 + Math.random() * 20) * 1000;
                const wait = (endAt - Date.now()) - lead;
                if (wait > 0) setTimeout(flush, wait);
            }

            function submitAll(auto) {
                if (submitting || halted) return;
                submitting = true;
                allowLeave = true;
                armed = false;
                writeNow();

                $('auto-input').value = auto ? '1' : '0';
                QUESTIONS.forEach(q => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'answers[' + q.id + ']';
                    const chosen = answerOf(q.id);
                    input.value = chosen === null ? '' : String(chosen);
                    form.appendChild(input);
                });

                $('review-submit').disabled = true;
                $('review-back').disabled = true;
                $('review-submit').textContent = 'Mengumpulkan...';
                form.submit();
            }

            function nextLock() {
                return (Math.floor(warnings / CFG.limit) + 1) * CFG.limit;
            }

            function updateWarningLabel() {
                $('warning-label').textContent = warnings > 0
                    ? 'Peringatan ' + warnings + ' (keluar sesi di ' + nextLock() + ')'
                    : 'Tanpa peringatan';
            }

            let overlayMode = 'start';
            function renderOverlay(mode) {
                const start = mode === 'start';

                $('icon-start').classList.toggle('hidden', !start);
                $('icon-warn').classList.toggle('hidden', start);
                $('overlay-icon').className = 'mx-auto flex h-12 w-12 items-center justify-center rounded-full '
                    + (start ? 'bg-primary/10 text-primary dark:text-primary-light' : 'bg-red-500/10 text-red-600 dark:text-red-400');

                $('overlay-rules').classList.toggle('hidden', !start);
                $('overlay-text').classList.toggle('hidden', start);

                if (start) {
                    $('overlay-title').textContent = 'Siap mengerjakan?';
                    $('rule-fullscreen').textContent = fsSupported
                        ? 'Ujian berjalan dalam layar penuh. Layar penuh akan aktif saat kamu menekan tombol mulai.'
                        : 'Perangkat ini tidak mendukung layar penuh, tetapi berpindah tab tetap dicatat sebagai pelanggaran.';
                    $('overlay-btn').textContent = 'Mulai Mengerjakan';
                } else {
                    $('overlay-title').textContent = 'Peringatan ' + warnings;
                    $('overlay-text').textContent = 'Kamu keluar dari halaman ujian atau layar penuh. Kejadian ini dicatat. Kamu akan dikeluarkan dari sesi pada peringatan ke-' + nextLock() + '. Waktu ujian tetap berjalan.';
                    $('overlay-btn').textContent = 'Kembali ke Ujian';
                }
            }

            function showOverlay(mode) {
                overlayMode = mode;
                if (reviewDialog.open) reviewDialog.close();
                $('overlay-hint').classList.add('hidden');
                renderOverlay(mode);
                overlay.classList.remove('hidden');
            }

            function refreshOverlay() {
                if (overlayMode === 'violation' && !overlay.classList.contains('hidden')) {
                    renderOverlay('violation');
                }
            }

            async function reportViolation(type) {
                const now = Date.now();
                if (halted || submitting || !armed) return;
                if (now - lastViolationAt < 1500) return;
                lastViolationAt = now;
                armed = false;

                warnings++;
                updateWarningLabel();
                showOverlay('violation');

                const snap = snapshot();

                for (let attempt = 0; attempt < 5; attempt++) {
                    try {
                        const data = await post(CFG.violationUrl, { type: type, answers: answersOf(snap) });
                        markSent(snap);

                        if (typeof data.warnings === 'number') {
                            warnings = data.warnings;
                            updateWarningLabel();
                            refreshOverlay();
                        }

                        sync(data);
                        return;
                    } catch (e) {
                        if (e.status === 401 || e.status === 419) {
                            sessionExpired();
                            return;
                        }
                        await sleep(1000 * (attempt + 1) + Math.random() * 500);
                    }
                }
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    writeNow();
                    reportViolation('halaman_tersembunyi');
                }
            });

            document.addEventListener('fullscreenchange', () => {
                if (!document.fullscreenElement) reportViolation('keluar_fullscreen');
            });

            $('overlay-btn').addEventListener('click', async () => {
                if (halted) return;

                if (fsSupported && !document.fullscreenElement) {
                    try { await document.documentElement.requestFullscreen(); } catch (e) { /* ditolak */ }

                    if (!document.fullscreenElement) {
                        $('overlay-hint').textContent = 'Layar penuh diperlukan. Izinkan layar penuh lalu tekan tombol lagi.';
                        $('overlay-hint').classList.remove('hidden');
                        return;
                    }
                }

                overlay.classList.add('hidden');
                armed = true;
            });

            const pad = n => String(n).padStart(2, '0');

            function format(seconds) {
                const h = Math.floor(seconds / 3600);
                const m = Math.floor((seconds % 3600) / 60);
                const s = seconds % 60;
                return (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(s);
            }

            function tick() {
                const left = Math.max(0, Math.round((endAt - Date.now()) / 1000));
                const text = format(left);
                const tone = left <= 300
                    ? 'text-red-600 dark:text-red-400'
                    : (left <= 900 ? 'text-amber-600 dark:text-amber-400' : 'text-primary dark:text-primary-light');

                $('timer').textContent = text;
                $('timer').className = TIMER_BASE + tone;
                $('review-timer').textContent = text;

                if (left <= 0 && !submitting && !halted) submitAll(true);
            }

            $('btn-prev').addEventListener('click', () => go(state.index - 1));
            $('btn-next').addEventListener('click', () => {
                if (state.index === total - 1) openReview(); else go(state.index + 1);
            });
            $('btn-flag').addEventListener('click', toggleFlag);
            $('clear-choice').addEventListener('click', clearChoice);
            $('review-back').addEventListener('click', () => reviewDialog.close());
            $('review-submit').addEventListener('click', () => submitAll(false));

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
                if (halted || reviewDialog.open || !overlay.classList.contains('hidden')) return;
                if (e.ctrlKey || e.metaKey || e.altKey) return;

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

            window.addEventListener('pagehide', writeNow);

            window.addEventListener('beforeunload', e => {
                if (!allowLeave) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            buildNav();
            renderQuestion();
            ensureNavVisible();
            updateWarningLabel();
            if (counts().answered > 0) setStatus('Jawaban sebelumnya dipulihkan', 'ok');
            showOverlay('start');
            tick();
            setInterval(tick, 1000);
            scheduleNext(true);
            scheduleFinalSave();
        })();
    </script>
</x-layout.app>