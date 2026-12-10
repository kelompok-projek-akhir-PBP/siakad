<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\FinanceIndexRequest;
use App\Http\Requests\Finance\SppRate\SppRateDestroyRequest;
use App\Http\Requests\Finance\SppRate\SppRateStoreRequest;
use App\Http\Requests\Finance\SppRate\SppRateUpdateRequest;
use App\Models\SppRate;
use App\Models\StudentSppRate;
use App\Services\Finance\SppBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SppRateController extends Controller
{
    public function index(FinanceIndexRequest $request): View
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $rates = SppRate::query()
            ->when($request->input('search'), function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()->paginate($perPage)->withQueryString();
        $canManage = $request->user()->hasAnyRole(['admin', 'superadmin']) || $request->user()->can('finance.spp.manage');

        return view('pages.finance.rates.index', compact('rates', 'canManage'));
    }

    public function edit(SppRate $rate, FinanceIndexRequest $request): View
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'superadmin']) || $request->user()->can('finance.spp.manage'), 403);

        return view('pages.finance.rates.edit', compact('rate'));
    }

    public function store(SppRateStoreRequest $request, SppBillingService $billing): RedirectResponse
    {
        $requestData = $request->validated();
        DB::transaction(function () use ($requestData, $request, $billing): void {
            $rate = SppRate::create($requestData);
            $billing->audit($request->user()->id, 'rate.saved', $rate);
        });

        toastr()->success('Tarif SPP berhasil ditambahkan.');

        return to_route('spp.rates');
    }

    public function update(SppRateUpdateRequest $request, SppRate $rate, SppBillingService $billing): RedirectResponse
    {
        $requestData = $request->validated();
        DB::transaction(function () use ($requestData, $request, $rate, $billing): void {
            $before = $rate->toArray();
            $rate->update($requestData);
            $billing->audit($request->user()->id, 'rate.saved', $rate, $before);
        });

        toastr()->success('Tarif SPP berhasil diperbarui. Tagihan lama tetap mengikuti nominal sebelumnya.');

        return to_route('spp.rates');
    }

    public function destroy(SppRateDestroyRequest $request, string $id, SppBillingService $billing): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($request, $id, $billing): bool {
            $rates = $request->filled('ids')
                ? SppRate::whereIn('id', $request->validated('ids'))->lockForUpdate()->get()
                : collect([SppRate::lockForUpdate()->findOrFail($id)]);

            if (StudentSppRate::whereIn('spp_rate_id', $rates->pluck('id'))->exists()) {
                return false;
            }

            foreach ($rates as $rate) {
                $billing->audit($request->user()->id, 'rate.deleted', $rate, $rate->toArray());
                $rate->delete();
            }

            return true;
        });

        if (! $deleted) {
            toastr()->error('Tarif tidak dapat dihapus karena sudah digunakan dalam penetapan siswa.');

            return back();
        }

        toastr()->success('Berhasil menghapus tarif SPP.');

        return back();
    }
}
