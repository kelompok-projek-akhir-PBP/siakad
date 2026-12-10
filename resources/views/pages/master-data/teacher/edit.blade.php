<x-layout.main title="Edit Guru">
    <x-ui.page-header title="Edit guru" :subtitle="$teacher->name . ' - ' . $teacher->nip"
                      :back="route('teachers.index')" back-label="Guru" />

    @include('pages.master-data.teacher._form', ['action' => route('teachers.update', $teacher->id), 'teacher' => $teacher])
</x-layout.main>