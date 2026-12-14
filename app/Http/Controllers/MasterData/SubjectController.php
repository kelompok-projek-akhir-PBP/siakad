<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\Subject\SubjectStoreRequest;
use App\Http\Requests\MasterData\Subject\SubjectUpdateRequest;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use DeletesRecords;

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $subjects = Subject::query()->when($request->input('search'), function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            });
        })->latest()->paginate($perPage)->withQueryString();

        return view('pages.master-data.subject.index', compact('subjects'));
    }

    public function create() {}

    public function store(SubjectStoreRequest $request)
    {
        $requestData = $request->validated();
        $requestData['is_active'] = isset($request->is_active_checkbox);
        Subject::create($requestData);
        toastr()->success('Berhasil menambahkan data mata pelajaran');

        return back();
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $subject = Subject::findOrFail($id);

        return view('pages.master-data.subject.edit', compact('subject'));
    }

    public function update(SubjectUpdateRequest $request, string $id)
    {
        $requestData = $request->validated();
        $subject = Subject::findOrFail($id);
        $requestData['is_active'] = isset($request->is_active_checkbox);
        $subject->update($requestData);
        toastr()->success('Berhasil memperbarui data mata pelajaran');

        return redirect()->route('subjects.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        [$deleted, $blocked] = $this->deleteEach(Subject::whereIn('id', $ids)->get());
        $this->flashDeleteResult($deleted, $blocked, 'mata pelajaran', 'Nonaktifkan mata pelajaran ini saja lewat menu Edit.');

        return back();
    }
}
