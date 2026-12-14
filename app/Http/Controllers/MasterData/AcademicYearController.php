<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\AcademicYear\AcademicYearStoreRequest;
use App\Http\Requests\MasterData\AcademicYear\AcademicYearUpdateRequest;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    use DeletesRecords;

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $academicYears = AcademicYear::query()
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%");
                });
            })
            ->latest()->paginate($perPage)->withQueryString();

        return view('pages.master-data.academic-year.index', compact('academicYears'));
    }

    public function create()
    {
        //
    }

    public function store(AcademicYearStoreRequest $request)
    {
        $requestData = $request->validated();

        // Dalam satu transaksi supaya tidak pernah ada dua tahun ajaran aktif
        DB::transaction(function () use ($request, $requestData) {
            if ($request->has('is_active_checkbox')) {
                AcademicYear::where('is_active', true)->update(['is_active' => false]);
                $requestData['is_active'] = true;
            }
            AcademicYear::create($requestData);
        });

        toastr()->success('Berhasil membuat tahun ajaran baru');

        return back();
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $academicYear = AcademicYear::findOrFail($id);

        return view('pages.master-data.academic-year.edit', compact('academicYear'));
    }

    public function update(AcademicYearUpdateRequest $request, string $id)
    {
        $requestData = $request->validated();
        $academicYear = AcademicYear::findOrFail($id);

        DB::transaction(function () use ($request, $requestData, $academicYear) {
            if ($request->has('is_active_checkbox')) {
                AcademicYear::where('is_active', true)->where('id', '!=', $academicYear->id)->update(['is_active' => false]);
                $requestData['is_active'] = true;
            }
            $academicYear->update($requestData);
        });

        toastr()->success('Berhasil memperbarui data tahun ajaran');

        return redirect()->route('academic-years.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        [$deleted, $blocked] = $this->deleteEach(AcademicYear::whereIn('id', $ids)->get());
        $this->flashDeleteResult($deleted, $blocked, 'tahun ajaran', 'Tahun ajaran yang sudah punya semester atau kelas tidak bisa dihapus.');

        return back();
    }
}
