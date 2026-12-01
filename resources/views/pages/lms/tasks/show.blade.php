@use('App\Support\ClassroomName')

<x-layout.main :title="$task->title">
    <header class="mb-3">
        <a href="{{ route('lms.rooms.show', $room) }}" class="text-xs text-primary hover:underline">
            ← {{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}
        </a>
        <div class="flex items-center gap-2 mt-2">
            <h1 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $task->title }}</h1>
            @if ($task->published_at === null)
                <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
            @elseif ($task->due_at->isPast())
                <x-ui.badge variant="danger" size="sm">Ditutup</x-ui.badge>
            @else
                <x-ui.badge variant="success" size="sm" dot>Dibuka</x-ui.badge>
            @endif
        </div>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <div class="grid grid-cols-12 gap-4">
        {{-- Kolom kiri --}}
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <x-ui.card title="Petunjuk Pengerjaan">
                @if ($task->description)
                    <div class="text-sm text-gray-700 leading-relaxed">{!! nl2br(e($task->description)) !!}</div>
                @else
                    <p class="text-sm text-gray-400">Tidak ada petunjuk pengerjaan.</p>
                @endif
            </x-ui.card>

            @if ($canManage && $questions)
                <x-ui.card title="Pratinjau Soal dan Kunci Jawaban" subtitle="Hanya terlihat oleh guru pengampu">
                    <div class="space-y-5">
                        @foreach ($questions as $i => $question)
                            <div>
                                <p class="text-sm font-semibold text-gray-800 mb-2">{{ $i + 1 }}. {{ $question->question_text }}</p>
                                <ul class="space-y-1">
                                    @foreach ($question->options as $j => $option)
                                        <li class="flex items-start gap-2 text-sm rounded-md px-2.5 py-1.5 {{ $option->is_correct ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium' : 'text-gray-700' }}">
                                            <span>{{ chr(65 + $j) }}.</span>
                                            <span class="flex-1">{{ $option->option_text }}</span>
                                            @if ($option->is_correct)
                                                <span class="text-[11px] font-semibold">Kunci</span>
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

        {{-- Kolom kanan --}}
        <div class="col-span-12 lg:col-span-4 space-y-4">
            <x-ui.card title="Ringkasan">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Jumlah soal</dt>
                        <dd class="font-semibold text-gray-800">{{ $task->questions_count }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Tenggat</dt>
                        <dd class="font-semibold text-gray-800">{{ $task->due_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Kesempatan</dt>
                        <dd class="font-semibold text-gray-800">1 kali</dd>
                    </div>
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
                                onsubmit="return confirm('Sembunyikan tugas ini? Siswa tidak dapat melihat maupun mengerjakannya, dan siswa yang sedang mengerjakan tidak bisa mengumpulkan. Data pengumpulan yang sudah ada tetap tersimpan.')">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="outline-secondary" class="w-full">Sembunyikan (Simpan ke Draf)</x-ui.button>
                            </form>
                        @endif

                        <x-ui.button :href="route('lms.tasks.submissions', $task)" class="w-full">Lihat Rekap Nilai</x-ui.button>
                        <x-ui.button variant="outline" :href="route('lms.tasks.edit', $task)" class="w-full">Edit</x-ui.button>

                        @unless ($locked)
                            <form action="{{ route('lms.tasks.destroy', $task) }}" method="POST"
                                onsubmit="return confirm('Hapus tugas ini beserta seluruh soalnya? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" class="w-full">Hapus</x-ui.button>
                            </form>
                        @endunless
                    </div>

                    <p class="text-xs text-gray-400 mt-3">
                        @if ($locked)
                            Sudah ada pengumpulan: soal dan kunci terkunci, dan tugas tidak dapat dihapus. Untuk menyembunyikan, gunakan tombol di atas.
                        @elseif ($task->published_at !== null)
                            Soal dan kunci hanya bisa diubah saat draf. Sembunyikan tugas terlebih dahulu untuk mengeditnya.
                        @endif
                    </p>
                </x-ui.card>
            @endif

            @if ($isStudent)
                <x-ui.card title="Pengerjaan">
                    @if ($submission)
                        <p class="text-xs text-gray-500">Nilai kamu</p>
                        <p class="text-4xl font-bold text-primary mt-1">{{ (float) $submission->score }}</p>
                        <p class="text-sm text-gray-600 mt-2">
                            {{ $submission->correct_count }} benar dari {{ $submission->total_questions }} soal
                        </p>
                        <p class="text-xs text-gray-400 mt-1">
                            Dikumpulkan {{ $submission->submitted_at->format('d M Y H:i') }}
                        </p>
                    @elseif ($task->due_at->isPast())
                        <x-ui.badge variant="danger" dot>Tidak Mengumpulkan</x-ui.badge>
                        <p class="text-sm text-gray-600 mt-3">
                            Tenggat sudah lewat dan kamu belum mengumpulkan tugas ini.
                        </p>
                    @else
                        <p class="text-sm text-gray-600 mb-4">
                            Setelah dikirim, jawaban tidak dapat diubah. Soal yang tidak dijawab dianggap salah.
                        </p>
                        <x-ui.button :href="route('lms.tasks.work', $task)" class="w-full">
                            Kerjakan Sekarang
                        </x-ui.button>
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layout.main>