@php
    $user = auth()->user();
    $name = $user->student?->name ?? $user->teacher?->name ?? $user->name;
    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $semester = $data['semester'] ?? $semester ?? null;
@endphp

<x-layout.main title="Dashboard">
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm text-fg-muted">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
            <h1 class="mt-1 truncate text-xl font-semibold tracking-tight text-fg">{{ $greeting }}, {{ $name }}</h1>
        </div>
        @if ($semester)
            <x-ui.badge variant="light" dot>
                Tahun ajaran {{ $semester->academic_year->name }}, Semester {{ ucfirst($semester->type) }}
            </x-ui.badge>
        @endif
    </header>

    @switch($role)
        @case('superadmin')
            @include('pages.dashboard._superadmin', ['data' => $data])
            @break

        @case('admin')
            @include('pages.dashboard._admin', ['data' => $data])
            @include('pages.dashboard._system', ['system' => $data['system']])
            @include('pages.dashboard.overview')
            @break

        @case('teacher')
            @can('dashboard.identity')
                @include('pages.dashboard.identity', ['person' => $teacher, 'isStudent' => false])
            @endcan
            @include('pages.dashboard._teacher', ['data' => $data])
            @break

        @case('student')
            @can('dashboard.identity')
                @include('pages.dashboard.identity', ['person' => $student, 'isStudent' => true])
            @endcan
            @include('pages.dashboard._student', ['data' => $data])
            @break

        @case('staff')
        @case('staff-akademik')
        @case('staff-keuangan')
            @include('pages.dashboard.overview')
            @break

        @default
            <x-ui.card>
                <p class="text-sm text-fg-soft">Akunmu belum punya peran yang dikenali. Hubungi admin sekolah.</p>
            </x-ui.card>
    @endswitch
</x-layout.main>
