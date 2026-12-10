<x-layout.main title="Tagihan SPP">
    <header class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tagihan SPP</h1>
            <p class="mt-1 text-sm text-fg-muted">Periode tagihan: {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y') }}</p>
        </div>
    </header>
    <hr class="my-5 border-line">
    @include('pages.finance.partials.feedback')
    @if (session('skippedStudents'))
        <div class="mb-4 rounded-lg border border-line p-4 text-sm">
            <p class="mb-2 font-semibold">Siswa yang dilewati</p>
            @foreach (session('skippedStudents') as $skipped)
                <p>{{ $skipped['name'] }} ({{ $skipped['nis'] }}) — {{ $skipped['reason'] }}</p>
            @endforeach
        </div>
    @endif
    @if ($canManage && $legacyDrafts->isNotEmpty())
        <div class="mb-4">
            <x-ui.card title="Draf Lama">
                @foreach ($legacyDrafts as $draft)
                    <form method="POST" action="{{ route('spp.batches.publish', $draft) }}" class="mb-3 flex flex-wrap items-center gap-3" data-confirm="Terbitkan seluruh tagihan dalam draf lama ini?">
                        @csrf
                        <span class="text-sm">#{{ $draft->id }} · {{ $draft->period->format('m/Y') }}</span>
                        <x-ui.button type="submit" size="sm">Terbitkan Draf Lama</x-ui.button>
                    </form>
                @endforeach
            </x-ui.card>
        </div>
    @endif
    <x-ui.card title="Daftar Siswa">
        <form id="spp-filters" method="GET" action="{{ route('spp.index') }}" class="mb-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.select name="academic_year_id" label="Tahun Ajaran">
                @foreach ($years as $option)
                    <x-ui.option :value="$option->id" :selected="$year?->id === $option->id">{{ $option->name }}</x-ui.option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="classroom_id" label="Kelas" placeholder="Pilih kelas" required>
                @foreach ($classrooms as $option)
                    <x-ui.option :value="$option->id" :selected="$classroom?->id === $option->id">{{ \App\Support\ClassroomName::of($option) }}</x-ui.option>
                @endforeach
            </x-ui.select>
            <x-ui.input type="month" name="period" label="Periode SPP" :value="$period" required />
            <x-ui.button type="submit" variant="outline">Tampilkan</x-ui.button>
        </form>
        @if ($canManage && $hasStudentFilters)
            <div class="mb-4 flex flex-col gap-3 rounded-xl border border-line bg-surface-muted/50 p-4 text-sm lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-x-5 gap-y-2">
                    <label class="flex items-center gap-2"><input id="spp-page" type="checkbox" class="rounded border-line-strong text-primary"> Pilih halaman ini</label>
                    <label class="flex items-center gap-2"><input id="spp-all" type="checkbox" class="rounded border-line-strong text-primary"> Semua {{ $selectedCount }} hasil filter, termasuk halaman lain</label>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span id="spp-count" class="text-xs text-fg-muted" aria-live="polite"></span>
                    <x-ui.button id="spp-clear" variant="ghost" size="sm">Kosongkan pilihan</x-ui.button>
                </div>
            </div>
        @endif
        <x-ui.datatable
            :headers="['Pilih', 'NIS', 'Nama Siswa', 'Tarif Berlaku', 'Tagihan Periode Ini', 'Aksi']"
            :paginator="$students"
            :query-params="array_merge($filters, ['period' => $period])"
            search-placeholder="Cari nama atau NIS..."
            :empty-message="$hasStudentFilters ? 'Tidak ada siswa aktif sesuai filter.' : 'Pilih kelas terlebih dahulu untuk menampilkan siswa.'"
        >
            @foreach ($students as $student)
                @php
                    $assignment = $assignments->get($student->id);
                    $bill = $bills->get($student->id);
                @endphp
                <tr class="text-center">
                    <td class="px-4 py-3">
                        @if ($canManage)
                            <input type="checkbox" data-spp-student value="{{ $student->id }}" aria-label="Pilih {{ $student->name }}" class="rounded border-line-strong text-primary">
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $student->nis }}</td>
                    <td class="px-4 py-3 text-left font-medium">{{ $student->name }}</td>
                    <td class="px-4 py-3">
                        @if ($assignment)
                            <p>Rp{{ number_format($assignment->amount, 0, ',', '.') }}</p>
                            <p class="text-xs text-fg-muted">{{ $assignment->rate_name }} · sejak {{ $assignment->effective_month->format('m/Y') }}</p>
                        @else
                            <span class="text-fg-muted">Belum ditetapkan</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if ($bill)
                            @include('pages.finance.partials.status', ['status' => $bill->status])
                            <p class="mt-1 text-xs">Rp{{ number_format($bill->amount, 0, ',', '.') }}</p>
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if ($bill)
                            <x-ui.button :href="route('spp.show', $bill)" size="sm" variant="outline">Detail</x-ui.button>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.datatable>
    </x-ui.card>
    @if ($canManage && $hasStudentFilters)
        <div class="mt-5">
            <x-ui.card title="Tindakan Massal">
            <p class="mb-4 text-sm text-fg-muted">Pilih siswa, tetapkan tarif bila diperlukan, lalu terbitkan tagihan.</p>
            <form id="spp-bulk" method="POST" action="{{ route('spp.store') }}" class="max-w-3xl space-y-4">
                @csrf
                @foreach ($filters as $key => $value)
                    @if ($value !== null)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <input type="hidden" name="selection" id="spp-selection" value="selected">
                <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div id="spp-ids"></div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <x-ui.input type="month" name="period" id="bulk-period" label="Periode / Mulai Berlaku" :value="old('period', $period)" required />
                    <x-ui.select name="spp_rate_id" label="Tarif SPP" required>
                        @foreach ($rates as $rate)
                            <x-ui.option :value="$rate->id" :selected="(int) old('spp_rate_id') === $rate->id">
                                {{ $rate->name }} · Rp{{ number_format($rate->amount, 0, ',', '.') }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input type="date" name="due_date" label="Jatuh Tempo Tagihan" :value="old('due_date', $period.'-10')" />
                    <div class="sm:col-span-2"><x-ui.input name="reason" label="Catatan Penetapan Tarif" :value="old('reason')" maxlength="1000" /></div>
                </div>
                <p class="text-xs text-fg-muted">Penerbitan memakai tarif siswa yang berlaku pada periode terpilih. Tagihan langsung tampil di akun siswa. Siswa tanpa tarif dan tagihan yang sudah ada dilewati.</p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" formaction="{{ route('spp.assign') }}" :disabled="! $hasStudentFilters" variant="outline" class="w-full sm:w-auto">Tetapkan Tarif</x-ui.button>
                    <x-ui.button type="submit" :disabled="! $hasStudentFilters" class="w-full sm:w-auto">Terbitkan Tagihan</x-ui.button>
                </div>
            </form>
            </x-ui.card>
        </div>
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
                    event.preventDefault();
                    const form = event.target;
                    const submitter = event.submitter;
                    const assigning = submitter?.hasAttribute('formaction');
                    Swal.fire({
                        title: assigning ? 'Tetapkan tarif SPP?' : 'Terbitkan tagihan SPP?',
                        text: (assigning ? 'Tetapkan tarif untuk ' : 'Tagihan langsung diterbitkan untuk ') + (all.checked ? @js($selectedCount) : selected.size) + ' siswa pada periode yang dipilih.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: assigning ? 'Ya, tetapkan tarif' : 'Ya, terbitkan',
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
    <script>
        document.querySelector('#spp-filters [name="academic_year_id"]').addEventListener('change', () => {
            const form = document.getElementById('spp-filters');
            form.querySelector('[name="classroom_id"]').value = '';
            form.requestSubmit();
        });
    </script>
</x-layout.main>
