<x-ui.modal id="edit-modal" title="Edit Tahun Ajaran" maxWidth="lg">
    <form id="edit-academic-year-form" action="{{ session('edit_action', '') }}" method="POST">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <x-ui.input
                name="name"
                id="edit_name"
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
                    id="edit_start_date"
                    type="date"
                    label="Tanggal Mulai"
                    value="{{ old('start_date') }}"
                    required
                />
            </div>
            <div class="col-span-12 md:col-span-6">
                <x-ui.input
                    name="end_date"
                    id="edit_end_date"
                    type="date"
                    label="Tanggal Selesai"
                    value="{{ old('end_date') }}"
                    required
                />
            </div>
        </div>
        <div class="text-end">
            <input id="edit_is_active" name="is_active_checkbox" type="checkbox" {{ old('is_active_checkbox') ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
            <label for="edit_is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Tahun Ajaran Aktif</label>
        </div>
    </form>

    <x-slot:footer>
        <x-ui.button type="button" variant="outline" onclick="document.getElementById('edit-modal').close()">
            Batal
        </x-ui.button>
        <x-ui.button type="reset" form="edit-academic-year-form" variant="outline">
            Reset
        </x-ui.button>
        <x-ui.button type="submit" form="edit-academic-year-form" variant="primary">
            Simpan Perubahan
        </x-ui.button>
    </x-slot:footer>
</x-ui.modal>

<script>
    window.openEditModal = function (button) {
        const editModal = document.getElementById('edit-modal');
        const editForm = document.getElementById('edit-academic-year-form');

        if (!editModal || !editForm) return;

        const actionUrl = button.getAttribute('data-action');
        const name = button.getAttribute('data-name');
        const startDate = button.getAttribute('data-start-date');
        const endDate = button.getAttribute('data-end-date');
        const isActive = button.getAttribute('data-is-active') === '1';

        editForm.setAttribute('action', actionUrl);
        document.getElementById('edit_name').value = name || '';
        document.getElementById('edit_start_date').value = startDate || '';
        document.getElementById('edit_end_date').value = endDate || '';
        document.getElementById('edit_is_active').checked = isActive;

        document.getElementById('edit_name').defaultValue = name || '';
        document.getElementById('edit_start_date').defaultValue = startDate || '';
        document.getElementById('edit_end_date').defaultValue = endDate || '';
        document.getElementById('edit_is_active').defaultChecked = isActive;

        editModal.showModal();
    };

    document.addEventListener('DOMContentLoaded', function () {
        const editModal = document.getElementById('edit-modal');

        if (editModal) {
            editModal.addEventListener('click', function (e) {
                const rect = editModal.getBoundingClientRect();
                const isInDialog = (
                    rect.top <= e.clientY &&
                    e.clientY <= rect.top + rect.height &&
                    rect.left <= e.clientX &&
                    e.clientX <= rect.left + rect.width
                );
                if (!isInDialog) {
                    editModal.close();
                }
            });
        }
    });
</script>