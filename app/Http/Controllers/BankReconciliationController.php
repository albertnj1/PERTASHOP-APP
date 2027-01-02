<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Shop;
use App\Services\BankReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BankReconciliationController extends Controller
{
    public function index(Request $request)
    {
        $shops = $this->getRoleScopedShops();
        $selectedShopId = $request->input('shop_id', $shops->first()?->id);
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());

        return view('bank_reconciliation.index', [
            'shops' => $shops,
            'selectedShopId' => $selectedShopId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'result' => null,
        ]);
    }

    public function reconcile(Request $request, BankReconciliationService $service)
    {
        $validated = $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'mutation_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120',
        ], [
            'mutation_file.required' => 'File mutasi bank wajib diunggah.',
            'mutation_file.mimes' => 'Format file harus CSV, XLSX, atau XLS.',
            'mutation_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $shopId = (int) $validated['shop_id'];
        $this->ensureAdminOwnsShop($shopId);

        $file = $request->file('mutation_file');
        $mutations = $service->parseMutationFile(
            $file->getRealPath(),
            $file->getClientOriginalExtension()
        );

        $result = $service->reconcile(
            $shopId,
            $validated['start_date'],
            $validated['end_date'],
            $mutations
        );

        $shop = Shop::find($shopId);
        AuditLog::log(
            'BANK_RECONCILIATION_UPLOAD',
            Shop::class,
            $shopId,
            "Upload & rekonsiliasi mutasi bank ({$file->getClientOriginalName()}) untuk cabang " . ($shop->nama ?? $shopId)
            . " periode {$validated['start_date']} s/d {$validated['end_date']} (Cocok: {$result['summary']['matched_count']}, Selisih: {$result['summary']['unmatched_reports_count']}, Belum Tercatat: {$result['summary']['unmatched_mutations_count']}).",
            null,
            null,
            $shopId
        );

        return view('bank_reconciliation.index', [
            'shops' => $this->getRoleScopedShops(),
            'selectedShopId' => $shopId,
            'startDate' => $validated['start_date'],
            'endDate' => $validated['end_date'],
            'result' => $result,
            'uploadedFileName' => $file->getClientOriginalName(),
        ]);
    }
}
