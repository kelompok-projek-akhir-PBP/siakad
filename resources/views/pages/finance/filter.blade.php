<form method="GET" action="{{ route('spp.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
    @if ($classroom)<input type="hidden" name="classroom_id" value="{{ $classroom->id }}">@endif
    <div class="w-full sm:w-60">
        <x-ui.select name="academic_year_id" label="Tahun Ajaran">
            @foreach ($years as $option)<x-ui.option :value="$option->id" :selected="$year?->id === $option->id">{{ $option->name }}</x-ui.option>@endforeach
        </x-ui.select>
    </div>
    <div class="w-full sm:w-56">
        <x-ui.select name="major_id" label="Jurusan" placeholder="Semua jurusan">
            <x-ui.option value="">Semua jurusan</x-ui.option>
            @foreach ($majors as $major)<x-ui.option :value="$major->id" :selected="(int) request('major_id') === $major->id">{{ $major->name }}</x-ui.option>@endforeach
        </x-ui.select>
    </div>
    <div class="w-full sm:w-48"><x-ui.input type="month" name="period" label="Periode SPP" :value="$period" required /></div>
    <x-ui.button type="submit" variant="outline" size="sm">Tampilkan</x-ui.button>
</form>
