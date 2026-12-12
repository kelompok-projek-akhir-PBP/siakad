<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\Semester\SemesterStoreRequest;
use App\Http\Requests\MasterData\Semester\SemesterUpdateRequest;
use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SemesterController extends Controller
{
    use DeletesRecords;

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $semesters = Semester::with('academic_year')
            ->when($request->input('search'), function ($query, $search) {
                $query->where('type', 'LIKE', "%{$search}%");
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $academicYears = AcademicYear::orderBy('name', 'desc')->get();

        return view('pages.master-data.semester.index', compact('semesters', 'academicYears'));
    }

    public function create()
    {
        //
    }

    public function store(SemesterStoreRequest $request)
    {
        $requestData = $request->validated();

        DB::transaction(function () use ($request, $requestData) {
            if ($request->has('is_active_checkbox')) {
                Semester::where('is_active', true)->update(['is_active' => false]);
                $requestData['is_active'] = true;
            }
            Semester::create($requestData);
        });

        toastr()->success('Berhasil membuat semester baru');

        return back();
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $semester = Semester::findOrFail($id);
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();

        return view('pages.master-data.semester.edit', compact('semester', 'academicYears'));
    }

    public function update(SemesterUpdateRequest $request, string $id)
    {
        $requestData = $request->validated();
        $semester = Semester::findOrFail($id);

        DB::transaction(function () use ($request, $requestData, $semester) {
            if ($request->has('is_active_checkbox')) {
                Semester::where('is_active', true)->where('id', '!=', $semester->id)->update(['is_active' => false]);
                $requestData['is_active'] = true;
            }
            $semester->update($requestData);
        });

        toastr()->success('Berhasil memperbarui data semester');

        return redirect()->route('semesters.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        [$deleted, $blocked] = $this->deleteEach(Semester::whereIn('id', $ids)->get());
        $this->flashDeleteResult($deleted, $blocked, 'semester', 'Semester yang sudah punya penugasan, ujian, atau rapor tidak bisa dihapus.');

        return back();
    }
}
