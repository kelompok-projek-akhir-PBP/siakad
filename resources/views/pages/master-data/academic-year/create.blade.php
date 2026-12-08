<x-ui.modal id="create-modal" title="Buat Tahun Ajaran Baru" maxWidth="lg">
    <form id="create-academic-year-form" action="{{ route('academic-years.store') }}" method="POST">
        @csrf
        <div class="mb-3">
            <x-ui.input
                name="name"
                id="name"
                type="text"
                label="Nama Tahun Ajaran"
                placeholder="Contoh: 2026 / 2027"
                value="{{ old('name') }}"
                required
            />
        </div>
        <div class="grid grid-cols-12 gap-4 mb-3">
            <div class="col-span-12 md:col-span-6">
                <x-ui.input
                    name="start_date"
                    id="start_date"
                    type="date"
                    label="Tanggal Mulai"
                    value="{{ old('start_date') }}"
                    required
                />
            </div>
            <div class="col-span-12 md:col-span-6">
                <x-ui.input
                    name="end_date"
                    id="end_date"
                    type="date"
                    label="Tanggal Selesai"
                    value="{{ old('end_date') }}"
                    required
                />
            </div>
        </div>
        <div class="text-end">
            <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
            <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Tahun Ajaran Aktif</label>
        </div>
    </form>

    <x-slot:footer>
        <x-ui.button type="button" variant="outline" onclick="document.getElementById('create-modal').close()">
            Batal
        </x-ui.button>
        <x-ui.button type="reset" form="create-academic-year-form" variant="outline">
            Reset
        </x-ui.button>
        <x-ui.button type="submit" form="create-academic-year-form" variant="primary">
            Kirim
        </x-ui.button>
    </x-slot:footer>
</x-ui.modal>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const createModal = document.getElementById('create-modal');

        @if ($errors->any())
            if (createModal) createModal.showModal();
        @endif

        if (createModal) {
            createModal.addEventListener('click', function (e) {
                const rect = createModal.getBoundingClientRect();
                const isInDialog = (
                    rect.top <= e.clientY &&
                    e.clientY <= rect.top + rect.height &&
                    rect.left <= e.clientX &&
                    e.clientX <= rect.left + rect.width
                );
                if (!isInDialog) {
                    createModal.close();
                }
            });
        }
    });
</script>