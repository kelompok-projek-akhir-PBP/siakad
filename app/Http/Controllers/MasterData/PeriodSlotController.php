<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\PeriodSlot\PeriodSlotStoreRequest;
use App\Http\Requests\MasterData\PeriodSlot\PeriodSlotUpdateRequest;
use App\Models\PeriodSlot;
use Illuminate\Http\Request;

class PeriodSlotController extends Controller
{
    /**
     * Display a listing of the resource.
     */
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

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PeriodSlotStoreRequest $request)
    {
        $requestData = $request->validated();
        $requestData['is_break'] = isset($request->is_break_checkbox);
        PeriodSlot::create($requestData);

        toastr()->success('Berhasil menambahkan slot jam pelajaran');

        return back();
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $periodSlot = PeriodSlot::findOrFail($id);

        return view('pages.master-data.period-slot.edit', compact('periodSlot'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PeriodSlotUpdateRequest $request, string $id)
    {
        $requestData = $request->validated();
        $periodSlot = PeriodSlot::findOrFail($id);
        $requestData['is_break'] = isset($request->is_break_checkbox);
        $periodSlot->update($requestData);

        toastr()->success('Berhasil memperbarui slot jam pelajaran');

        return redirect()->route('period-slots.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->filled('ids')) {
            $ids = (array) $request->input('ids');
            PeriodSlot::whereIn('id', $ids)->delete();
            toastr()->success('Berhasil menghapus '.count($ids).' slot jam pelajaran');

            return back();
        }

        $periodSlot = PeriodSlot::findOrFail($id);
        $periodSlot->delete();
        toastr()->success('Berhasil menghapus slot jam pelajaran');

        return back();
    }
}
