<x-layout.main title="Kriteria Kenaikan Kelas">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Kriteria Kenaikan Kelas</h1>
            <p class="text-sm text-gray-500">Atur batas rekomendasi sistem untuk evaluasi kenaikan kelas dan kelulusan.</p>
        </div>
        <x-ui.button :href="route('promotions.index')" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <x-ui.card title="Kriteria Rekomendasi">
        <form action="{{ route('promotions.settings') }}" method="POST" class="max-w-3xl">@csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.input type="number" name="max_failed" label="Maksimal mapel-semester belum tuntas" min="0" max="100" :value="$settings['promotion.max_failed'] ?? 3" required />
                <x-ui.input type="number" name="max_alpa" label="Maksimal alpa (%)" min="0" max="100" step="0.01" :value="$settings['promotion.max_alpa'] ?? 10" required />
                <x-ui.input type="number" name="graduation_level" label="Tingkat akhir / kelulusan" min="1" max="12" :value="$settings['promotion.graduation_level'] ?? 12" required />
            </div>
            <p class="mt-3 text-sm text-gray-500">Mapel yang belum tuntas pada dua semester dihitung dua kali. Rekomendasi memakai rapor ganjil dan genap yang sudah terbit. Kehadiran dihitung per pertemuan tercatat; tanpa catatan kehadiran perlu evaluasi.</p>
            <div class="mt-5 flex justify-end gap-2">
                <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                <x-ui.button type="submit">Simpan Kriteria</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.main>
