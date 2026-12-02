<x-layout.main :title="$exam->title">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $exam->title }}</h1>
        <p class="text-sm text-gray-500 mt-1">
            {{ $exam->subject->name }} &middot; {{ $questions->count() }} soal &middot;
            Ditutup {{ $exam->close_at->format('d M Y H:i') }}
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    {{-- Penghitung waktu: menempel di bawah navbar --}}
    <div class="sticky top-16 z-20 mb-4 flex items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-xs">
        <span class="text-sm text-gray-500">Sisa waktu</span>
        <span id="timer" class="font-mono text-xl font-bold text-primary">--:--</span>
    </div>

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
                                   {{ (int) ($saved[$question->id] ?? 0) === $option->id ? 'checked' : '' }}>
                            <span>{{ chr(65 + $j) }}. {{ $option->option_text }}</span>
                        </label>
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach

        <x-ui.button type="submit" id="submit-btn">Kumpulkan</x-ui.button>
    </form>

    <script>
        (function () {
            const form = document.getElementById('exam-form');
            const timer = document.getElementById('timer');
            const autoInput = document.getElementById('auto-input');
            const btn = document.getElementById('submit-btn');
            const total = {{ $questions->count() }};

            const endAt = Date.now() + {{ (int) $remainingSeconds }} * 1000;
            let submitting = false;

            function pad(n) { return String(n).padStart(2, '0'); }

            function format(seconds) {
                const h = Math.floor(seconds / 3600);
                const m = Math.floor((seconds % 3600) / 60);
                const s = seconds % 60;
                return (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(s);
            }

            function tick() {
                const left = Math.max(0, Math.round((endAt - Date.now()) / 1000));
                timer.textContent = format(left);

                if (left <= 0 && !submitting) {
                    submitting = true;
                    autoInput.value = '1';
                    btn.disabled = true;
                    form.submit(); 
            }

            form.addEventListener('submit', function (e) {
                if (submitting) return;

                const answered = form.querySelectorAll('input[type=radio]:checked').length;
                const message = answered < total
                    ? 'Masih ada ' + (total - answered) + ' soal belum dijawab. Tetap kumpulkan?'
                    : 'Kumpulkan sekarang? Jawaban tidak dapat diubah.';

                if (!confirm(message)) {
                    e.preventDefault();
                    return;
                }

                submitting = true;
                btn.disabled = true;
            });

            tick();
            setInterval(tick, 1000);
        })();
    </script>
</x-layout.main>