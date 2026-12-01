@use('App\Support\ClassroomName')

<x-layout.main :title="$task->title">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $task->title }}</h1>
        <p class="text-sm text-gray-500 mt-1">
            {{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }} ·
            Tenggat {{ $task->due_at->format('d M Y H:i') }}
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <form id="task-form" action="{{ route('lms.tasks.submit', $task) }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">

        @foreach ($questions as $i => $question)
            <x-ui.card>
                <p class="text-sm font-semibold text-gray-800 mb-3">{{ $i + 1 }}. {{ $question->question_text }}</p>
                <div class="space-y-2">
                    @foreach ($question->options as $j => $option)
                        <label class="flex items-start gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" class="mt-1">
                            <span>{{ chr(65 + $j) }}. {{ $option->option_text }}</span>
                        </label>
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach

        <x-ui.button type="submit">Kumpulkan</x-ui.button>
    </form>

    <script>
        document.getElementById('task-form').addEventListener('submit', function (e) {
            const total = {{ $questions->count() }};
            const answered = this.querySelectorAll('input[type=radio]:checked').length;
            const msg = answered < total
                ? 'Masih ada ' + (total - answered) + ' soal belum dijawab. Tetap kumpulkan?'
                : 'Kumpulkan sekarang? Jawaban tidak dapat diubah.';
            if (!confirm(msg)) e.preventDefault();
        });
    </script>
</x-layout.main>