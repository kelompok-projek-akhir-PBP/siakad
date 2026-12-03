<x-layout.app :title="$exam->title">
    <div class="min-h-screen bg-slate-50 dark:bg-gray-950 font-sans">

        {{-- Bilah atas: judul, peringatan, sisa waktu --}}
        <div class="sticky top-0 z-30 border-b border-gray-200 bg-white px-4 py-3 shadow-xs">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-gray-900">{{ $exam->title }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $exam->subject->name }} &middot; {{ $questions->count() }} soal</p>
                </div>
                <div class="shrink-0 text-right">
                    <p id="timer" class="font-mono text-xl font-bold text-primary">--:--</p>
                    <p id="warning-label" class="text-[11px] text-gray-500"></p>
                </div>
            </div>
        </div>

        <main class="mx-auto max-w-3xl space-y-4 p-4">
            <form id="exam-form" action="{{ route('cbt.exams.submit', $exam) }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="auto" id="auto-input" value="0">

                @foreach ($questions as $i => $question)
                    <x-ui.card>
                        <p class="text-sm font-semibold text-gray-800 mb-3">{{ $i + 1 }}. {{ $question->question_text }}</p>
                        <div class="space-y-2">
                            @foreach ($question->options as $j => $option)
                                <label class="flex items-start gap-2 text-sm text-gray-700 cursor-pointer">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" class="mt-1"
                                           {{ (int) ($saved[$question->id]['option'] ?? 0) === $option->id ? 'checked' : '' }}>
                                    <span>{{ chr(65 + $j) }}. {{ $option->option_text }}</span>
                                </label>
                            @endforeach
                        </div>
                    </x-ui.card>
                @endforeach

                <x-ui.button type="submit" id="submit-btn">Kumpulkan</x-ui.button>
            </form>
        </main>

        {{-- Penutup layar: awal ujian dan setiap kali ada pelanggaran --}}
        <div id="overlay" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-xl">
                <h2 id="overlay-title" class="text-lg font-semibold text-gray-900"></h2>
                <p id="overlay-text" class="mt-2 text-sm leading-relaxed text-gray-600"></p>
                <p id="overlay-hint" class="mt-2 hidden text-xs text-red-600"></p>
                <button type="button" id="overlay-btn"
                        class="mt-5 w-full cursor-pointer rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white hover:bg-[#117ec2]">
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const CONFIG = {
                saveUrl: @json(route('cbt.exams.save', $exam)),
                violationUrl: @json(route('cbt.exams.violation', $exam)),
                showUrl: @json(route('cbt.exams.show', $exam)),
                indexUrl: @json(route('cbt.exams.index')),
                storageKey: 'cbt-answers-{{ $exam->id }}-{{ auth()->id() }}-{{ $attemptId }}',
                interval: {{ (int) config('siakad.cbt.autosave_interval_seconds', 60) }} * 1000,
                jitter: 5000,
                limit: {{ (int) $warningLimit }},
                total: {{ $questions->count() }},
            };

            const form = document.getElementById('exam-form');
            const csrf = form.querySelector('input[name=_token]').value;
            const timerEl = document.getElementById('timer');
            const warningEl = document.getElementById('warning-label');
            const autoInput = document.getElementById('auto-input');
            const submitBtn = document.getElementById('submit-btn');
            const overlay = document.getElementById('overlay');
            const overlayTitle = document.getElementById('overlay-title');
            const overlayText = document.getElementById('overlay-text');
            const overlayHint = document.getElementById('overlay-hint');
            const overlayBtn = document.getElementById('overlay-btn');

            const fsSupported = !!document.documentElement.requestFullscreen;

            let endAt = Date.now() + {{ (int) $remainingSeconds }} * 1000;
            let warnings = {{ (int) $warnings }};
            let armed = false;   
            let halted = false;   
            let submitting = false;
            let allowLeave = false;
            let lastViolationAt = 0;
            let failures = 0;
            let flushing = false;

            const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

            function loadLocal() {
                try { return JSON.parse(localStorage.getItem(CONFIG.storageKey)) || {}; }
                catch (e) { return {}; }
            }

            function saveLocal() {
                try { localStorage.setItem(CONFIG.storageKey, JSON.stringify(local)); }
                catch (e) { /* penyimpanan penuh atau diblokir: abaikan */ }
            }

            const local = loadLocal();
            const server = @json($saved);

            Object.entries(server).forEach(([qid, s]) => {
                const l = local[qid];
                if (!l || l.t < s.at) {
                    local[qid] = { o: s.option, t: s.at, sent: true };
                }
            });

            Object.entries(local).forEach(([qid, l]) => {
                const input = form.querySelector('input[name="answers[' + qid + ']"][value="' + l.o + '"]');
                if (input) input.checked = true;
            });
            saveLocal();

            form.addEventListener('change', e => {
                const match = /^answers\[(\d+)\]$/.exec(e.target.name || '');
                if (!match) return;
                local[match[1]] = { o: Number(e.target.value), t: Date.now(), sent: false };
                saveLocal();
            });

            function snapshot() {
                const snap = {};
                Object.entries(local).forEach(([qid, l]) => {
                    if (!l.sent) snap[qid] = { o: l.o, t: l.t };
                });
                return snap;
            }

            function answersOf(snap) {
                const answers = {};
                Object.entries(snap).forEach(([qid, s]) => { answers[qid] = s.o; });
                return answers;
            }

            function markSent(snap) {
                Object.entries(snap).forEach(([qid, s]) => {
                    if (local[qid] && local[qid].t === s.t) local[qid].sent = true;
                });
                saveLocal();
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
                        halt('Pengerjaan direset', 'Pengerjaanmu direset oleh admin. Masukkan token untuk memulai ulang dari awal.', CONFIG.showUrl);
                        break;
                    case 'stopped':
                        halt('Ujian dihentikan', 'Ujian ini dihentikan oleh admin. Jawaban yang sudah tersimpan tetap aman.', CONFIG.indexUrl);
                        break;
                    case 'closed':
                        halt('Waktu ujian telah berakhir', 'Jawabanmu dikumpulkan otomatis.', CONFIG.showUrl);
                        break;
                    case 'submitted':
                        halt('Ujian sudah dikumpulkan', 'Jawabanmu sudah tercatat.', CONFIG.showUrl);
                        break;
                    case 'locked':
                        halt('Kamu dikeluarkan dari sesi', 'Pelanggaran sudah mencapai batas. Hubungi pengawas, lalu masukkan token terbaru untuk melanjutkan.', CONFIG.showUrl);
                        break;
                }

                return false;
            }

            function sessionExpired() {
                halt('Sesi login berakhir', 'Silakan login kembali. Jawaban yang tersimpan di server tidak hilang.', CONFIG.showUrl);
            }

            async function flush() {
                if (halted || submitting || flushing) return;
                flushing = true;
                const snap = snapshot();

                try {
                    const data = await post(CONFIG.saveUrl, { answers: answersOf(snap) });
                    failures = 0;
                    markSent(snap);
                    sync(data);
                } catch (e) {
                    if (e.status === 401 || e.status === 419) {
                        sessionExpired();
                    } else {
                        failures++;
                    }
                } finally {
                    flushing = false;
                }
            }

            function scheduleNext(first) {
                if (halted) return;
                let delay;

                if (first) {
                    delay = Math.random() * CONFIG.interval;
                } else if (failures > 0) {
                    delay = Math.min(30000, 1000 * Math.pow(2, failures)) + Math.random() * 2000;
                } else {
                    delay = CONFIG.interval + (Math.random() * 2 - 1) * CONFIG.jitter;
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

            function nextLock() {
                return (Math.floor(warnings / CONFIG.limit) + 1) * CONFIG.limit;
            }

            function updateWarningLabel() {
                warningEl.textContent = warnings > 0
                    ? 'Peringatan ' + warnings + ' (keluar sesi di ' + nextLock() + ')'
                    : 'Tanpa peringatan';
            }

            let overlayMode = 'start';
            function renderOverlay(mode) {
                if (mode === 'start') {
                    overlayTitle.textContent = 'Siap mengerjakan?';
                    overlayText.textContent = fsSupported
                        ? 'Ujian berjalan dalam layar penuh. Pindah tab atau keluar dari layar penuh dicatat sebagai pelanggaran. Setiap ' + CONFIG.limit + ' pelanggaran kamu dikeluarkan dari sesi. Waktu ujian tetap berjalan.'
                        : 'Perangkat ini tidak mendukung layar penuh, tetapi berpindah tab tetap dicatat sebagai pelanggaran. Setiap ' + CONFIG.limit + ' pelanggaran kamu dikeluarkan dari sesi. Waktu ujian tetap berjalan.';
                    overlayBtn.textContent = 'Mulai Mengerjakan';
                } else {
                    overlayTitle.textContent = 'Peringatan ' + warnings;
                    overlayText.textContent = 'Kamu keluar dari halaman ujian atau layar penuh. Kejadian ini dicatat. Kamu akan dikeluarkan dari sesi pada peringatan ke-' + nextLock() + '. Waktu ujian tetap berjalan.';
                    overlayBtn.textContent = 'Kembali ke Ujian';
                }
            }

            function showOverlay(mode) {
                overlayMode = mode;
                overlayHint.classList.add('hidden');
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
                        const data = await post(CONFIG.violationUrl, { type: type, answers: answersOf(snap) });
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
                if (document.hidden) reportViolation('halaman_tersembunyi');
            });

            document.addEventListener('fullscreenchange', () => {
                if (!document.fullscreenElement) reportViolation('keluar_fullscreen');
            });

            overlayBtn.addEventListener('click', async () => {
                if (halted) return;

                if (fsSupported && !document.fullscreenElement) {
                    try { await document.documentElement.requestFullscreen(); } catch (e) { /* ditolak */ }

                    if (!document.fullscreenElement) {
                        overlayHint.textContent = 'Layar penuh diperlukan. Izinkan layar penuh lalu tekan tombol lagi.';
                        overlayHint.classList.remove('hidden');
                        return;
                    }
                }

                overlay.classList.add('hidden');
                armed = true;
            });

            function pad(n) { return String(n).padStart(2, '0'); }

            function format(seconds) {
                const h = Math.floor(seconds / 3600);
                const m = Math.floor((seconds % 3600) / 60);
                const s = seconds % 60;
                return (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(s);
            }

            function tick() {
                const left = Math.max(0, Math.round((endAt - Date.now()) / 1000));
                timerEl.textContent = format(left);

                if (left <= 0 && !submitting && !halted) {
                    submitting = true;
                    allowLeave = true;
                    armed = false;
                    autoInput.value = '1';
                    submitBtn.disabled = true;
                    form.submit();
                }
            }

            form.addEventListener('submit', e => {
                if (submitting) return;
                e.preventDefault();
                if (halted) return;

                const answered = form.querySelectorAll('input[type=radio]:checked').length;
                const text = answered < CONFIG.total
                    ? 'Masih ada ' + (CONFIG.total - answered) + ' soal belum dijawab. Tetap kumpulkan?'
                    : 'Jawaban tidak dapat diubah setelah dikumpulkan.';

                armed = false;

                Swal.fire({
                    title: 'Kumpulkan ujian?',
                    text: text,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, kumpulkan',
                    cancelButtonText: 'Kembali mengerjakan',
                    reverseButtons: true,
                }).then(result => {
                    if (result.isConfirmed) {
                        submitting = true;
                        allowLeave = true;
                        submitBtn.disabled = true;
                        form.submit();
                    } else {
                        armed = true;
                    }
                });
            });

            window.addEventListener('beforeunload', e => {
                if (!allowLeave) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            updateWarningLabel();
            showOverlay('start');
            tick();
            setInterval(tick, 1000);
            scheduleNext(true);
            scheduleFinalSave();
        })();
    </script>
</x-layout.app>