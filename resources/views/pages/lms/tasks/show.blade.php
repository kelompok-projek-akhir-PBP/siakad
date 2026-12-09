@use('App\Support\ClassroomName')

<x-layout.main :title="$task->title">
    <header class="mb-6">
        <a href="{{ route('lms.rooms.show', $room) }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> {{ $room->subject->name }} - {{ ClassroomName::of($room->classroom) }}
        </a>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <h1 class="text-xl font-semibold tracking-tight text-fg">{{ $task->title }}</h1>
            @if ($task->published_at === null)
                <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
            @elseif ($task->due_at->isPast())
                <x-ui.badge variant="danger" size="sm">Ditutup</x-ui.badge>
            @else
                <x-ui.badge variant="success" size="sm" dot>Dibuka</x-ui.badge>
            @endif
        </div>
        <p class="mt-1 text-sm text-fg-muted">Tenggat {{ $task->due_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</p>
    </header>

    <div class="grid grid-cols-12 gap-4">
        {{-- Kiri --}}
        <div class="col-span-12 space-y-4 lg:col-span-8">
            <x-ui.card title="Petunjuk pengerjaan">
                @if ($task->description)
                    <p class="whitespace-pre-line text-sm leading-relaxed text-fg-soft">{{ $task->description }}</p>
                @else
                    <p class="text-sm text-fg-muted">Guru tidak menulis petunjuk khusus untuk tugas ini.</p>
                @endif
            </x-ui.card>

            @if ($canManage && $questions)
                <x-ui.card title="Soal dan kunci jawaban" subtitle="Hanya terlihat oleh guru pengampu">
                    <div class="space-y-6">
                        @foreach ($questions as $i => $question)
                            <div>
                                <p class="mb-2 text-sm font-semibold text-fg">{{ $i + 1 }}. {{ $question->question_text }}</p>
                                <ul class="space-y-1">
                                    @foreach ($question->options as $j => $option)
                                        <li class="flex items-start gap-2 rounded-md px-2.5 py-1.5 text-sm {{ $option->is_correct ? 'bg-emerald-500/10 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:text-emerald-300' : 'text-fg-soft' }}">
                                            <span>{{ chr(65 + $j) }}.</span>
                                            <span class="flex-1">{{ $option->option_text }}</span>
                                            @if ($option->is_correct)
                                                <span class="text-[11px] font-semibold">Jawaban benar</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>

        {{-- Kanan --}}
        <div class="col-span-12 space-y-4 lg:col-span-4">
            <x-ui.card title="Ringkasan">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-fg-muted">Jumlah soal</dt>
                        <dd class="font-semibold text-fg">{{ $task->questions_count }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-fg-muted">Kesempatan</dt>
                        <dd class="font-semibold text-fg">1 kali</dd>
                    </div>
                    @if ($canManage)
                        <div class="flex items-center justify-between">
                            <dt class="text-fg-muted">Sudah mengumpulkan</dt>
                            <dd class="font-semibold text-fg">{{ $submissionCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-fg-muted">Sedang mengerjakan</dt>
                            <dd class="font-semibold text-fg">{{ $workingCount }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>

            @if ($canManage)
                <x-ui.card title="Kelola">
                    <div class="space-y-2">
                        @if ($task->published_at === null)
                            <form action="{{ route('lms.tasks.publish', $task) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="success" class="w-full">Terbitkan</x-ui.button>
                            </form>
                        @else
                            <form action="{{ route('lms.tasks.unpublish', $task) }}" method="POST"
                                  onsubmit="return confirm('Sembunyikan tugas ini? Siswa tidak bisa melihat atau mengerjakannya, dan siswa yang sedang mengerjakan belum bisa mengumpulkan. Data yang sudah dikumpulkan tetap aman.')">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="outline-secondary" class="w-full">Sembunyikan (simpan ke draf)</x-ui.button>
                            </form>
                        @endif

                        <x-ui.button :href="route('lms.tasks.submissions', $task)" class="w-full">Lihat rekap nilai</x-ui.button>
                        <x-ui.button variant="outline" :href="route('lms.tasks.edit', $task)" class="w-full">Edit</x-ui.button>

                        @unless ($locked)
                            <form action="{{ route('lms.tasks.destroy', $task) }}" method="POST"
                                  onsubmit="return confirm('Hapus tugas ini beserta semua soalnya? Tindakan ini tidak bisa dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" class="w-full">Hapus</x-ui.button>
                            </form>
                        @endunless
                    </div>

                    <div class="mt-3 space-y-2 text-xs text-fg-muted">
                        @if ($locked)
                            <p>Sudah ada {{ $submissionCount }} siswa yang mengumpulkan, jadi soal dan kunci jawaban tidak bisa diubah dan tugas tidak bisa dihapus. Untuk membukanya lagi, reset pengerjaan siswa di halaman rekap nilai.</p>
                        @elseif ($task->published_at !== null)
                            <p>Soal dan kunci jawaban hanya bisa diubah saat tugas disembunyikan. Klik "Sembunyikan" dulu, lalu pilih Edit.</p>
                        @endif
                        @if ($workingCount > 0)
                            <p>{{ $workingCount }} siswa sedang mengerjakan. Jawaban sementara mereka tersimpan otomatis.</p>
                        @endif
                    </div>
                </x-ui.card>
            @endif

            @if ($isStudent)
                <x-ui.card title="Pengerjaanmu">
                    @if ($submission)
                        <p class="text-xs text-fg-muted">Nilaimu</p>
                        <p class="mt-1 text-4xl font-semibold text-primary dark:text-primary-light">{{ (float) $submission->score }}</p>
                        <p class="mt-2 text-sm text-fg-soft">{{ $submission->correct_count }} benar dari {{ $submission->total_questions }} soal</p>
                        <p class="mt-1 text-xs text-fg-muted">Dikumpulkan {{ $submission->submitted_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</p>
                    @elseif ($task->due_at->isPast())
                        <x-ui.badge variant="danger" dot>Tidak mengumpulkan</x-ui.badge>
                        <p class="mt-3 text-sm text-fg-soft">Tenggat sudah lewat dan kamu belum mengumpulkan tugas ini.</p>
                    @else
                        <p class="mb-4 text-sm text-fg-soft">
                            Kamu hanya punya satu kesempatan. Jawabanmu tersimpan otomatis selama mengerjakan, jadi kamu bisa keluar dan lanjut lagi sebelum tenggat.
                        </p>
                        <x-ui.button id="work-button" :href="route('lms.tasks.work', $task)" class="w-full">Kerjakan sekarang</x-ui.button>
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>

    @if ($isStudent)
        <script>
            (function () {
                const prefix = 'lms-task-{{ auth()->id() }}-{{ $task->id }}-';
                let keys = [];
                try {
                    keys = Object.keys(localStorage).filter(k => k.startsWith(prefix));
                } catch (e) {
                    return;
                }

                @if ($submission || $task->due_at->isPast())
                    keys.forEach(k => localStorage.removeItem(k));
                @else
                    if (keys.length) {
                        const button = document.getElementById('work-button');
                        if (button) button.textContent = 'Lanjutkan mengerjakan';
                    }
                @endif
            })();
        </script>
    @endif
</x-layout.main>