<form method="GET" action="{{ route($filterRoute) }}" class="mb-4 flex flex-wrap items-end gap-2">
    @isset($classroom)
        <input type="hidden" name="classroom_id" value="{{ $classroom->id }}">
    @endisset
    <div class="w-full sm:w-64">
        <x-ui.select name="semester_id" id="filter_semester_id" label="Semester" placeholder="Pilih Semester">
            @foreach ($semesters as $option)
                <x-ui.option :value="$option->id" :selected="$semester?->id === $option->id">{{ $option->academic_year->name }} · {{ ucfirst($option->type) }}</x-ui.option>
            @endforeach
        </x-ui.select>
    </div>
    <div class="flex items-center gap-2">
        <x-ui.button type="submit">Filter</x-ui.button>
        <x-ui.button :href="route($filterRoute, isset($classroom) ? ['classroom_id' => $classroom->id] : [])" variant="outline">Reset</x-ui.button>
    </div>
</form>
