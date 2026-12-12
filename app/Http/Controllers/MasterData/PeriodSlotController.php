<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\PeriodSlot\PeriodSlotStoreRequest;
use App\Http\Requests\MasterData\PeriodSlot\PeriodSlotUpdateRequest;
use App\Models\PeriodSlot;
use Illuminate\Http\Request;

class PeriodSlotController extends Controller
{
    use DeletesRecords;

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $periodSlots = PeriodSlot::query()
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('label', 'LIKE', "%{$search}%")
                        ->orWhere('slot_number', 'LIKE', "%{$search}%");
                });
            })
            ->orderBy('slot_number')
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.master-data.period-slot.index', compact('periodSlots'));
    }

    public function create()
    {
        //
    }

    public function store(PeriodSlotStoreRequest $request)
    {
        $requestData = $request->validated();
        $requestData['is_break'] = isset($request->is_break_checkbox);
        PeriodSlot::create($requestData);

        toastr()->success('Berhasil menambahkan slot jam pelajaran');

        return back();
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $periodSlot = PeriodSlot::findOrFail($id);

        return view('pages.master-data.period-slot.edit', compact('periodSlot'));
    }

    public function update(PeriodSlotUpdateRequest $request, string $id)
    {
        $requestData = $request->validated();
        $periodSlot = PeriodSlot::findOrFail($id);
        $requestData['is_break'] = isset($request->is_break_checkbox);
        $periodSlot->update($requestData);

        toastr()->success('Berhasil memperbarui slot jam pelajaran');

        return redirect()->route('period-slots.index');
    }

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        [$deleted, $blocked] = $this->deleteEach(PeriodSlot::whereIn('id', $ids)->get());
        $this->flashDeleteResult($deleted, $blocked, 'slot jam pelajaran', 'Slot yang sudah dipakai jadwal harus dilepas dari jadwal dulu.');

        return back();
    }
}
