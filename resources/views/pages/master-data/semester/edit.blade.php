<x-layout.main title="Edit Semester">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Semester</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    <div>
        <x-ui.card title="Edit Semester">
            <form action="{{ route('semesters.update', $semester->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.select name="academic_year_id" id="academic_year_id" label="Tahun Ajaran" placeholder="Pilih Tahun Ajaran" required>
                            @foreach ($academicYears as $year)
                                <x-ui.option value="{{ $year->id }}" :selected="old('academic_year_id', $semester->academic_year_id) == $year->id">
                                    {{ $year->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.select name="type" id="type" label="Tipe Semester" placeholder="Pilih Tipe" required>
                            <x-ui.option value="ganjil" :selected="old('type', $semester->type) === 'ganjil'">Ganjil</x-ui.option>
                            <x-ui.option value="genap" :selected="old('type', $semester->type) === 'genap'">Genap</x-ui.option>
                        </x-ui.select>
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="start_date"
                            id="start_date"
                            type="date"
                            label="Tanggal Mulai"
                            value="{{ old('start_date', $semester->start_date) }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="end_date"
                            id="end_date"
                            type="date"
                            label="Tanggal Selesai"
                            value="{{ old('end_date', $semester->end_date) }}"
                            required
                        />
                    </div>
                </div>
                <div class="mb-3 text-end">
                    <input id="is_active" name="is_active_checkbox" type="checkbox" {{ $semester->is_active ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Semester Aktif</label>
                </div>
                <div class="my-5 grid grid-cols-12 gap-2">
                    <div class="col-span-6"></div>
                    <div class="col-span-3">
                        <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                    </div>
                    <div class="col-span-3">
                        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Perubahan</x-ui.button>
                    </div>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
