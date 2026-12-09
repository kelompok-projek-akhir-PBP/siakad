<x-layout.main title="SPP Kelas">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3"><h1 class="font-semibold text-fg">SPP · {{ \App\Support\ClassroomName::of($classroom) }}</h1><x-ui.button :href="route('spp.index', ['academic_year_id' => $year?->id, 'period' => $period])" variant="outline" size="sm">Kembali ke Kelas</x-ui.button></header>
    <hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <x-ui.card title="Daftar Siswa">
        @include('pages.finance.filter')
        @if ($canManage)
            <div class="mb-4 flex flex-wrap items-center gap-4 rounded-lg border border-line bg-surface-muted p-3 text-sm">
                <label class="flex items-center gap-2"><input id="spp-page" type="checkbox" class="rounded border-line-strong text-primary"> Pilih halaman ini</label>
                <label class="flex items-center gap-2"><input id="spp-all" type="checkbox" class="rounded border-line-strong text-primary"> Semua {{ $selectedCount }} hasil filter, termasuk halaman lain</label>
                <span id="spp-count" class="text-fg-muted" aria-live="polite"></span>
                <button type="button" id="spp-clear" class="text-primary hover:underline">Kosongkan pilihan</button>
            </div>
        @endif
        <x-ui.datatable :headers="['Pilih', 'NIS', 'Nama Siswa', 'Tarif Berlaku', 'Tagihan Periode Ini', 'Aksi']" :paginator="$students" :query-params="array_merge($filters, ['period' => $period])" search-placeholder="Cari nama atau NIS...">
            @forelse ($students as $student)
                @php $assignment = $assignments->get($student->id); $bill = $bills->get($student->id); @endphp
                <tr class="text-center">
                    <td class="px-4 py-3">@if ($canManage)<input type="checkbox" data-spp-student value="{{ $student->id }}" aria-label="Pilih {{ $student->name }}" class="rounded border-line-strong text-primary">@else — @endif</td>
                    <td class="px-4 py-3">{{ $student->nis }}</td><td class="px-4 py-3 text-left font-medium">{{ $student->name }}</td>
                    <td class="px-4 py-3">@if ($assignment)<p>Rp{{ number_format($assignment->amount, 0, ',', '.') }}</p><p class="text-xs text-fg-muted">{{ $assignment->rate_name }} · sejak {{ $assignment->effective_month->format('m/Y') }}</p>@else<span class="text-fg-muted">Belum ditetapkan</span>@endif</td>
                    <td class="px-4 py-3">@if ($bill)@include('pages.finance.status', ['status' => $bill->status])<p class="mt-1 text-xs">Rp{{ number_format($bill->amount, 0, ',', '.') }}</p>@else — @endif</td>
                    <td class="px-4 py-3">@if ($bill)<x-ui.button :href="route('spp.show', $bill)" size="sm" variant="outline">Detail</x-ui.button>@else — @endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-fg-muted">Tidak ada siswa aktif sesuai filter.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
    @if ($canManage)
        <div class="mt-5"><x-ui.card title="Tindakan untuk Siswa Terpilih">
            <form id="spp-bulk" method="POST" action="{{ route('spp.bulk') }}" class="max-w-3xl space-y-4">
                @csrf
                @foreach ($filters as $key => $value)@if ($value !== null)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
                <input type="hidden" name="selection" id="spp-selection" value="selected">
                <div id="spp-ids"></div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <x-ui.input type="month" name="period" id="bulk-period" label="Periode / Mulai Berlaku" :value="old('period', $period)" required />
                    <x-ui.select name="spp_rate_id" label="Tarif yang Ditetapkan" placeholder="Nominal khusus">
                        <x-ui.option value="">Nominal khusus</x-ui.option>
                        @foreach ($rates as $rate)<x-ui.option :value="$rate->id" :selected="(int) old('spp_rate_id') === $rate->id">{{ $rate->name }} · Rp{{ number_format($rate->amount, 0, ',', '.') }}</x-ui.option>@endforeach
                    </x-ui.select>
                    <x-ui.input type="number" name="amount" label="Nominal Khusus (Rp)" :value="old('amount')" min="1" max="100000000" hint="Isi jika memilih nominal khusus." />
                    <x-ui.input type="date" name="due_date" label="Jatuh Tempo Tagihan" :value="old('due_date', $period.'-10')" />
                    <div class="sm:col-span-2"><x-ui.input name="reason" label="Catatan Penetapan Tarif" :value="old('reason')" maxlength="1000" /></div>
                </div>
                <p class="text-xs text-fg-muted">Tetapkan tarif terlebih dahulu. Pratinjau tagihan memakai tarif siswa yang berlaku pada periode terpilih. Tagihan baru terlihat oleh siswa setelah diterbitkan.</p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" name="operation" value="assign" size="sm" variant="outline">Tetapkan Tarif</x-ui.button>
                    <x-ui.button type="submit" name="operation" value="preview" size="sm">Pratinjau Tagihan</x-ui.button>
                </div>
            </form>
        </x-ui.card></div>
        <script>
            (() => {
                const key = @js('spp-selection:'.auth()->id().':'.hash('sha256', json_encode($filters)));
                let stored = {};
                try { stored = JSON.parse(sessionStorage.getItem(key) || '{}'); } catch (_) {}
                const selected = new Set((stored.ids || []).map(String));
                const all = document.getElementById('spp-all');
                const page = document.getElementById('spp-page');
                const rows = [...document.querySelectorAll('[data-spp-student]')];
                all.checked = !!stored.all;
                function sync() {
                    rows.forEach(row => { row.checked = all.checked || selected.has(row.value); row.disabled = all.checked; });
                    page.checked = rows.length > 0 && rows.every(row => row.checked);
                    page.disabled = all.checked;
                    document.getElementById('spp-count').textContent = (all.checked ? @js($selectedCount) : selected.size) + ' siswa terpilih';
                    document.getElementById('spp-selection').value = all.checked ? 'all' : 'selected';
                    const inputs = document.getElementById('spp-ids');
                    inputs.replaceChildren();
                    if (!all.checked) selected.forEach(id => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'student_ids[]'; input.value = id; inputs.append(input); });
                    try { sessionStorage.setItem(key, JSON.stringify({ ids: [...selected], all: all.checked })); } catch (_) {}
                }
                rows.forEach(row => row.addEventListener('change', () => { row.checked ? selected.add(row.value) : selected.delete(row.value); sync(); }));
                page.addEventListener('change', () => { rows.forEach(row => page.checked ? selected.add(row.value) : selected.delete(row.value)); sync(); });
                all.addEventListener('change', sync);
                document.getElementById('spp-clear').addEventListener('click', () => { selected.clear(); all.checked = false; sync(); });
                document.getElementById('spp-bulk').addEventListener('submit', event => {
                    if (event.target.dataset.confirmed === 'true') return;
                    if (!all.checked && !selected.size) {
                        event.preventDefault();
                        Swal.fire({ icon: 'info', title: 'Belum ada siswa terpilih', text: 'Pilih siswa terlebih dahulu.' });
                        return;
                    }
                    if (event.submitter?.value !== 'assign') return;
                    event.preventDefault();
                    const form = event.target;
                    const submitter = event.submitter;
                    Swal.fire({
                        title: 'Tetapkan tarif SPP?',
                        text: 'Tetapkan tarif untuk ' + (all.checked ? @js($selectedCount) : selected.size) + ' siswa pada periode yang dipilih?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, tetapkan tarif',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then(result => {
                        if (!result.isConfirmed) return;
                        form.dataset.confirmed = 'true';
                        form.requestSubmit(submitter);
                        delete form.dataset.confirmed;
                    });
                });
                sync();
            })();
        </script>
    @endif
</x-layout.main>
