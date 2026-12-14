<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\Major\MajorStoreRequest;
use App\Http\Requests\MasterData\Major\MajorUpdateRequest;
use App\Models\Major;
use Illuminate\Http\Request;

class MajorController extends Controller
{
    use DeletesRecords;

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $majors = Major::query()->when($request->input('search'), function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            });
        })->latest()->paginate($perPage)->withQueryString();

        return view('pages.master-data.major.index', compact('majors'));
    }

    public function create()
    {
        //
    }

    public function store(MajorStoreRequest $request)
    {
        $requestData = $request->validated();
        $requestData['is_active'] = isset($request->is_active_checkbox);
        Major::create($requestData);
        toastr()->success('Berhasil menambahkan data jurusan');

        return back();
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $major = Major::findOrFail($id);

        return view('pages.master-data.major.edit', compact('major'));
    }

    public function update(MajorUpdateRequest $request, string $id)
    {
        $requestData = $request->validated();
        $major = Major::findOrFail($id);
        $requestData['is_active'] = isset($request->is_active_checkbox);
        $major->update($requestData);
        toastr()->success('Berhasil memperbarui data jurusan');

        return redirect()->route('majors.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        [$deleted, $blocked] = $this->deleteEach(Major::whereIn('id', $ids)->get());
        $this->flashDeleteResult($deleted, $blocked, 'jurusan', 'Nonaktifkan jurusan ini saja lewat menu Edit.');

        return back();
    }
}
