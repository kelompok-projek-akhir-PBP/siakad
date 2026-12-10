@php $item = $subject ?? null; @endphp

<div class="space-y-4">
    <x-ui.input name="name" label="Nama mata pelajaran" placeholder="Contoh: Matematika" value="{{ $item?->name }}" required />

    <x-ui.textarea name="description" label="Deskripsi" rows="3"
                   hint="Tampil di kartu ruang pembelajaran (LMS). Boleh dikosongkan."
                   value="{{ $item?->description }}" />

    <x-ui.input name="kkm" type="number" min="0" max="100" label="KKM" placeholder="Contoh: 75"
                value="{{ $item?->kkm ?? 75 }}" required />

    <div>
        <x-ui.label value="Bobot nilai akhir (%)" />
        <div class="grid grid-cols-3 gap-3">
            <x-ui.input name="weight_activity" type="number" min="0" max="100" label="Keaktifan" value="{{ $item?->weight_activity ?? 20 }}" required />
            <x-ui.input name="weight_lesson" type="number" min="0" max="100" label="Pelajaran" value="{{ $item?->weight_lesson ?? 30 }}" required />
            <x-ui.input name="weight_exam" type="number" min="0" max="100" label="Ujian" value="{{ $item?->weight_exam ?? 50 }}" required />
        </div>
        <p id="weight-total" class="mt-2 text-xs"></p>
    </div>

    <x-ui.checkbox name="is_active_checkbox" label="Mata pelajaran aktif"
                   hint="Yang nonaktif tidak bisa dipakai pada penugasan baru, tetapi tetap tampil di riwayat."
                   :checked="$item ? (bool) $item->is_active : true" />
</div>

<script>
    (function () {
        const ids = ['weight_activity', 'weight_lesson', 'weight_exam'];
        const out = document.getElementById('weight-total');

        function update() {
            const total = ids.reduce((sum, id) => sum + (Number(document.getElementById(id).value) || 0), 0);
            out.textContent = 'Total bobot: ' + total + '%' + (total === 100 ? '' : ' (harus tepat 100%)');
            out.className = 'mt-2 text-xs ' + (total === 100
                ? 'text-emerald-600 dark:text-emerald-400'
                : 'text-amber-600 dark:text-amber-400');
        }

        ids.forEach(id => document.getElementById(id).addEventListener('input', update));
        update();
    })();
</script>