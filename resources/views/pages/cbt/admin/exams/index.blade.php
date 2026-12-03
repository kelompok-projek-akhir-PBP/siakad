<x-layout.main title="Kelola Ujian">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Kelola Ujian (CBT)</h1>
        <p class="text-sm text-gray-500 mt-1">Buat ujian, susun soal, pilih kelas peserta, dan kelola token.</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <x-ui.card>
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-4">
            <form method="GET" action="{{ route('cbt.admin.exams.index') }}" class="grid grid-cols-12 gap-3 flex-1">
                <div class="col-span-12 md:col-span-5">
                    <x-ui.input name="search" placeholder="Cari judul ujian" value="{{ request('search') }}" />
                </div>
                <div class="col-span-6 md:col-span-3">
                    <x-ui.select name="category">
                        <x-ui.option value="">Semua Kategori</x-ui.option>
                        @foreach (['UTS' => 'UTS', 'UAS' => 'UAS', 'LAINNYA' => 'Lainnya'] as $value => $label)
                            <x-ui.option :value="$value" :selected="request('category') === $value">{{ $label }}</x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="col-span-6 md:col-span-2">
                    <x-ui.select name="status">
                        <x-ui.option value="">Semua Status</x-ui.option>
                        <x-ui.option value="draf" :selected="request('status') === 'draf'">Draf</x-ui.option>
                        <x-ui.option value="diterbitkan" :selected="request('status') === 'diterbitkan'">Diterbitkan</x-ui.option>
                    </x-ui.select>
                </div>
                <div class="col-span-12 md:col-span-2">
                    <x-ui.button type="submit" variant="outline" class="w-full">Filter</x-ui.button>
                </div>
            </form>

            <x-ui.button :href="route('cbt.admin.exams.create')">Buat Ujian</x-ui.button>
        </div>

        @if ($exams->isEmpty())
            <p class="text-sm text-gray-500">Belum ada ujian.</p>
        @else
            <x-ui.table :striped="true" :headers="['No', 'Judul', 'Mapel', 'Kategori', 'Jadwal', 'Soal', 'Kelas', 'Status', 'Aksi']">
                @foreach ($exams as $i => $exam)
                    @php([$phaseLabel, $phaseVariant] = $exam->phase())
                    <tr>
                        <td class="px-5 py-3 text-center">{{ $exams->firstItem() + $i }}</td>
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $exam->title }}</td>
                        <td class="px-5 py-3 text-center">{{ $exam->subject->name }}</td>
                        <td class="px-5 py-3 text-center">
                            <x-ui.badge variant="light" size="sm">{{ $exam->category }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-center text-xs text-gray-600">
                            {{ $exam->open_at->format('d M Y H:i') }}
                            &ndash;
                            {{ $exam->close_at->isSameDay($exam->open_at) ? $exam->close_at->format('H:i') : $exam->close_at->format('d M Y H:i') }}
                        </td>
                        <td class="px-5 py-3 text-center">{{ $exam->questions_count }}</td>
                        <td class="px-5 py-3 text-center">{{ $exam->classrooms_count }}</td>
                        <td class="px-5 py-3 text-center">
                            <x-ui.badge :variant="$phaseVariant" size="sm" dot>{{ $phaseLabel }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <x-ui.button size="sm" variant="outline" :href="route('cbt.admin.exams.show', $exam)">Detail</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="my-3">
                {{ $exams->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layout.main>