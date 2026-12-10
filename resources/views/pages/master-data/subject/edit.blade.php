<x-layout.main title="Edit Mata Pelajaran">
    <header class="mb-3 flex items-center justify-between gap-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Mata Pelajaran</h1>
        <x-ui.button href="{{ route('subjects.index') }}" variant="outline">
            <x-lucide-arrow-left class="w-4 h-4" />
            Kembali
        </x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    <div>
        <x-ui.card title="Edit Mata Pelajaran">
            <form action="{{ route('subjects.update', $subject->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <x-ui.input
                        name="name"
                        id="name"
                        type="text"
                        label="Nama Mata Pelajaran"
                        placeholder="Contoh: Matematika"
                        value="{{ old('name', $subject->name) }}"
                        required
                    />
                </div>
                <div class="mb-3">
                    <x-ui.input
                        name="kkm"
                        id="kkm"
                        type="number"
                        label="KKM"
                        value="{{ old('kkm', $subject->kkm) }}"
                        required
                    />
                </div>
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-4">
                        <x-ui.input
                            name="weight_activity"
                            id="weight_activity"
                            type="number"
                            label="Bobot Keaktifan (%)"
                            value="{{ old('weight_activity', $subject->weight_activity) }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <x-ui.input
                            name="weight_lesson"
                            id="weight_lesson"
                            type="number"
                            label="Bobot Tugas (%)"
                            value="{{ old('weight_lesson', $subject->weight_lesson) }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <x-ui.input
                            name="weight_exam"
                            id="weight_exam"
                            type="number"
                            label="Bobot Ujian (%)"
                            value="{{ old('weight_exam', $subject->weight_exam) }}"
                            required
                        />
                    </div>
                </div>
                <div class="mb-3 text-end">
                    <input id="is_active" name="is_active_checkbox" type="checkbox" {{ $subject->is_active ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Mata Pelajaran Aktif</label>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
