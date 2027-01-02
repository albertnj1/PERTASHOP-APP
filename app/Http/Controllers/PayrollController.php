<?php

namespace App\Http\Controllers;

use App\Models\PayrollDetail;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\Shop;
use App\Services\PayrollCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayrollController extends Controller
{
    public function __construct(private PayrollCalculationService $calculationService) {}

    /**
     * Halaman utama Penggajian: list periode + form generate.
     */
    public function index(Request $request)
    {
        PayrollSystemController::ensurePayrollSchema();
        $shops = $this->getAccessibleShops();

        $selectedShopId = $request->input('shop_id', $shops->first()?->id);
        $selectedTahun  = $request->input('tahun', now()->year);
        $selectedShop   = $shops->firstWhere('id', $selectedShopId);

        $activePayrollSystem = $selectedShopId
            ? PayrollSystem::where('shop_id', $selectedShopId)->where('aktif', true)->latest()->first()
            : null;

        $periods = PayrollPeriod::with(['shop', 'payrollSystem', 'details.operator.user', 'generatedBy'])
            ->where('shop_id', $selectedShopId)
            ->where('tahun', $selectedTahun)
            ->orderByDesc('bulan')
            ->get();

        $availableYears  = range(now()->year, now()->year - 3);
        $periodStatusMap = $periods->pluck('status', 'bulan');

        return view('payroll.index', compact(
            'shops', 'selectedShop', 'activePayrollSystem', 'periods', 'selectedShopId', 'selectedTahun', 'availableYears', 'periodStatusMap'
        ));
    }

    /**
     * Generate payroll untuk toko & bulan yang dipilih.
     * Memanggil PayrollCalculationService.
     */
    public function generate(Request $request)
    {
        PayrollSystemController::ensurePayrollSchema();
        $validated = $request->validate([
            'shop_id'            => 'required|exists:shops,id',
            'bulan'              => 'required|integer|between:1,12',
            'tahun'              => 'required|integer|min:2020|max:2099',
            'tipe_skema'         => 'nullable|in:komisi_murni,gaji_pokok_murni,hibrid',
            'rate_per_liter'     => 'nullable|numeric|min:0',
            'nominal_gaji_pokok' => 'nullable|numeric|min:0',
            'jatah_libur'        => 'nullable|integer|min:0|max:15',
            'metode_split'       => 'nullable|in:per_hari_penuh,proporsional_jam_kerja,flat_bulanan_prorata_hari',
            'pakai_shift'        => 'nullable|boolean',
            'operator_ids'       => 'nullable|array',
            'operator_ids.*'     => 'integer|exists:operators,id',
        ]);

        $shopId = (int) $validated['shop_id'];
        if (Auth::user()?->role === 'admin') {
            $this->ensureAdminOwnsShop($shopId);
        }

        $selectedOperatorIds = null;
        if ($request->boolean('operator_selection_submitted')) {
            $requestedIds = collect($validated['operator_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->all();
            $selectedOperatorIds = \App\Models\Operator::where('shop_id', $shopId)
                ->whereIn('id', $requestedIds ?: [-1])
                ->pluck('id')
                ->all();

            if (empty($selectedOperatorIds)) {
                return back()->withErrors([
                    'operator_ids' => 'Pilih minimal 1 operator yang terhubung ke cabang Pertashop ini.',
                ])->withInput();
            }
        }

        try {
            if ($request->has('pakai_shift')) {
                Shop::where('id', $shopId)->update(['is_shift_based' => $request->boolean('pakai_shift')]);
            }

            if (
                $request->filled('tipe_skema') ||
                $request->has('rate_per_liter') ||
                $request->has('nominal_gaji_pokok') ||
                $request->has('jatah_libur') ||
                $request->filled('metode_split')
            ) {
                $shop   = Shop::findOrFail($shopId);
                $system = PayrollSystem::where('shop_id', $shopId)->where('aktif', true)->latest()->first();

                if (!$system) {
                    $defaults = $shop->getDefaultPayrollNominals();
                    $payload  = PayrollSystem::normalizeSchemeFields(array_merge($defaults, [
                        'shop_id'               => $shopId,
                        'nama_sistem'           => 'Sistem Penggajian ' . $shop->nama,
                        'tipe_skema'            => $validated['tipe_skema'] ?? $defaults['tipe_skema'],
                        'rate_per_liter'        => $validated['rate_per_liter'] ?? $defaults['rate_per_liter'],
                        'nominal_gaji_pokok'    => $validated['nominal_gaji_pokok'] ?? $defaults['nominal_gaji_pokok'],
                        'jatah_libur'           => $validated['jatah_libur'] ?? 4,
                        'metode_split'          => $validated['metode_split'] ?? ($shop->isShiftBased() ? 'proporsional_jam_kerja' : 'per_hari_penuh'),
                        'perlakuan_losses_gain' => 'losses_only',
                        'aktif'                 => true,
                    ]));
                    $system = PayrollSystem::create($payload);
                } else {
                    $payload = PayrollSystem::normalizeSchemeFields([
                        'tipe_skema'         => $validated['tipe_skema'] ?? $system->tipe_skema,
                        'rate_per_liter'     => $request->has('rate_per_liter') ? ($validated['rate_per_liter'] ?? 0) : $system->rate_per_liter,
                        'nominal_gaji_pokok' => $request->has('nominal_gaji_pokok') ? ($validated['nominal_gaji_pokok'] ?? 0) : $system->nominal_gaji_pokok,
                        'jatah_libur'        => $request->has('jatah_libur') ? ($validated['jatah_libur'] ?? 4) : ($system->jatah_libur ?? 4),
                        'metode_split'       => $validated['metode_split'] ?? $system->metode_split,
                        'aktif'              => true,
                    ]);
                    $system->update($payload);
                }
                $system->deactivateSiblings();
            }

            $period = $this->calculationService->generate(
                $shopId,
                (int) $validated['bulan'],
                (int) $validated['tahun'],
                Auth::id(),
                $selectedOperatorIds
            );

            if ($request->has('custom_items') && is_array($request->input('custom_items'))) {
                foreach ($request->input('custom_items') as $item) {
                    if (empty($item['nama_item']) || empty($item['jumlah']) || floatval($item['jumlah']) <= 0) {
                        continue;
                    }
                    $operatorId = !empty($item['operator_id']) ? (int)$item['operator_id'] : null;

                    $details = $operatorId
                        ? $period->details->where('operator_id', $operatorId)
                        : $period->details;

                    foreach ($details as $detail) {
                        $detail->items()->create([
                            'tipe'      => in_array($item['tipe'] ?? 'tambahan', ['tambahan', 'potongan']) ? $item['tipe'] : 'tambahan',
                            'nama_item' => trim($item['nama_item']),
                            'jumlah'    => floatval($item['jumlah']),
                        ]);
                        $detail->recalculateTHP();
                    }
                }
            }

            \App\Models\AuditLog::log(
                action: 'PAYROLL_GENERATE',
                modelType: \App\Models\PayrollPeriod::class,
                modelId: $period->id,
                description: "Generate penggajian periode {$period->periode_label} untuk cabang #{$shopId}.",
                shopId: $shopId
            );

            return redirect()
                ->route('payroll.show', $period->id)
                ->with('success', "Penggajian berhasil di-generate untuk periode {$period->periode_label}.");

        } catch (\Exception $e) {
            return back()->withErrors(['generate' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Bulk generate penggajian untuk SELURUH toko aktif dalam 1 klik.
     * Mengabaikan/melewati toko yang status penggajian bulan tersebut sudah FINAL.
     */
    public function bulkGenerate(Request $request)
    {
        PayrollSystemController::ensurePayrollSchema();
        $validated = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|min:2020|max:2099',
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];

        $shops = Shop::query();
        if (Auth::user()->role === 'admin') {
            $shops->whereIn('id', $this->getAdminShopIds() ?: [-1]);
        }
        $activeShops = $shops->get();

        $generatedCount = 0;
        $skippedShops = [];
        $generatedShops = [];

        foreach ($activeShops as $shop) {
            $existing = PayrollPeriod::where('shop_id', $shop->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->first();

            if ($existing && $existing->isFinal()) {
                $skippedShops[] = $shop->nama;
                continue;
            }

            try {
                $period = $this->calculationService->generate($shop->id, $bulan, $tahun, Auth::id());
                $generatedCount++;
                $generatedShops[] = $shop->nama;
            } catch (\Throwable $e) {
                // Catat jika ada error toko
            }
        }

        $msg = "Bulk generate selesai! {$generatedCount} toko berhasil di-generate sebagai draft.";
        if (count($skippedShops) > 0) {
            $msg .= " (Toko dilewati karena sudah Final: " . implode(', ', $skippedShops) . ")";
        }

        return redirect()->route('payroll.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('success', $msg);
    }

    /**
     * Tampilkan detail periode gaji (tabel per operator, inline editable).
     */
    public function show(PayrollPeriod $payroll)
    {
        PayrollSystemController::ensurePayrollSchema();
        $payroll->load([
            'shop',
            'payrollSystem',
            'generatedBy',
            'details.operator.user',
            'details.loanDeductions.employeeLoan',
            'details.items',
            'dailySplits.operator.user',
        ]);

        return view('payroll.show', compact('payroll'));
    }

    /**
     * Update satu komponen manual di payroll_detail (inline edit via AJAX).
     * Tidak bisa dilakukan jika periode sudah final.
     */
    public function updateDetail(Request $request, PayrollPeriod $payroll, PayrollDetail $detail)
    {
        $this->ensureAdminOwnsShop((int) $payroll->shop_id);
        if ($payroll->isFinal()) {
            return response()->json(['error' => 'Periode sudah difinalisasi, tidak bisa diedit.'], 403);
        }

        $validated = $request->validate([
            'lembur'               => 'nullable|numeric|min:0',
            'lembur_hari_raya'     => 'nullable|numeric|min:0',
            'bonus'                => 'nullable|numeric|min:0',
            'thr'                  => 'nullable|numeric|min:0',
            'potongan_tidak_masuk' => 'nullable|numeric|min:0',
            'kurang_setoran'       => 'nullable|numeric|min:0',
            'tabungan_gaji'        => 'nullable|numeric|min:0',
            'tabungan_setoran'     => 'nullable|numeric|min:0',
            'potongan_hutang'      => 'nullable|numeric|min:0',
            'catatan'              => 'nullable|string|max:500',
        ]);

        $detail->fill($validated);
        $detail->recalculateTHP();

        return response()->json([
            'success'           => true,
            'take_home_pay'     => $detail->take_home_pay,
            'sisa_kurang_bayar' => $detail->sisa_kurang_bayar,
            'total_gaji_kotor'  => $detail->total_gaji_kotor,
            'total_potongan'    => $detail->total_potongan,
        ]);
    }

    /**
     * Tambah komponen item tambahan/potongan baru secara dinamis (Keterangan + Nominal).
     */
    public function addItem(Request $request, PayrollPeriod $payroll, PayrollDetail $detail)
    {
        $this->ensureAdminOwnsShop((int) $payroll->shop_id);
        if ($payroll->isFinal()) {
            return response()->json(['error' => 'Periode sudah difinalisasi, tidak bisa menambah item.'], 403);
        }

        $validated = $request->validate([
            'tipe'      => 'required|in:tambahan,potongan',
            'nama_item' => 'required|string|max:255',
            'jumlah'    => 'required|numeric|min:0',
            'keterangan'=> 'nullable|string|max:500',
        ]);

        $item = $detail->items()->create($validated);
        $detail->load('items');
        $detail->recalculateTHP();

        return response()->json([
            'success'           => true,
            'item'              => $item,
            'take_home_pay'     => $detail->take_home_pay,
            'total_gaji_kotor'  => $detail->total_gaji_kotor,
            'total_potongan'    => $detail->total_potongan,
        ]);
    }

    /**
     * Hapus komponen item tambahan/potongan dinamis.
     */
    public function deleteItem(PayrollPeriod $payroll, PayrollDetail $detail, \App\Models\PayrollDetailItem $item)
    {
        $this->ensureAdminOwnsShop((int) $payroll->shop_id);
        if ($payroll->isFinal()) {
            return response()->json(['error' => 'Periode sudah difinalisasi, tidak bisa menghapus item.'], 403);
        }

        $item->delete();
        $detail->load('items');
        $detail->recalculateTHP();

        return response()->json([
            'success'           => true,
            'take_home_pay'     => $detail->take_home_pay,
            'total_gaji_kotor'  => $detail->total_gaji_kotor,
            'total_potongan'    => $detail->total_potongan,
        ]);
    }

    /**
     * Finalisasi periode gaji: mengunci data, tidak bisa di-generate ulang.
     */
    public function finalize(PayrollPeriod $payroll)
    {
        $this->ensureAdminOwnsShop((int) $payroll->shop_id);
        if ($payroll->isFinal()) {
            return back()->withErrors(['finalize' => 'Periode sudah difinalisasi.']);
        }

        // Realisasikan pemotongan cicilan kasbon (potong saldo pokok & tandai lunas jika habis)
        $this->calculationService->finalizePayrollLoans($payroll);

        $payroll->update(['status' => 'final']);

        \App\Models\AuditLog::log(
            action: 'PAYROLL_FINALIZE',
            modelType: \App\Models\PayrollPeriod::class,
            modelId: $payroll->id,
            description: "Finalisasi penggajian periode {$payroll->periode_label} untuk cabang #{$payroll->shop_id}.",
            shopId: (int) $payroll->shop_id
        );

        return back()->with('success', "Penggajian periode {$payroll->periode_label} berhasil difinalisasi.");
    }

    /**
     * Export slip gaji semua operator dalam 1 periode ke PDF.
     */
    public function exportPdf(PayrollPeriod $payroll)
    {
        $user = Auth::user();
        if ($user->role === 'investor') {
            $investorShops = $user->investor?->shops?->pluck('id')->toArray() ?? [];
            if (!in_array($payroll->shop_id, $investorShops)) {
                abort(403, 'Anda tidak memiliki hak akses ke data penggajian outlet ini.');
            }
        } elseif ($user->role === 'admin') {
            if (!in_array((int) $payroll->shop_id, $this->getAdminShopIds(), true)) {
                abort(403, 'Anda tidak memiliki hak akses ke data penggajian outlet ini.');
            }
        }

        $payroll->load([
            'shop',
            'payrollSystem',
            'details.operator.user',
            'details.loanDeductions.employeeLoan',
            'details.items',
        ]);

        $pdf = Pdf::loadView('pdf.payroll_slip', compact('payroll'))
            ->setPaper('a4', 'portrait');

        $filename = 'slip-gaji-' . strtolower(str_replace(' ', '-', $payroll->shop->nama))
            . '-' . $payroll->bulan . '-' . $payroll->tahun . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Hapus periode draft (periode final tidak bisa dihapus).
     */
    public function destroy(PayrollPeriod $payroll)
    {
        $this->ensureAdminOwnsShop((int) $payroll->shop_id);
        if ($payroll->isFinal()) {
            return response()->json(['error' => 'Periode final tidak bisa dihapus.'], 403);
        }

        $payrollId = $payroll->id;
        $payrollShopId = (int) $payroll->shop_id;
        $payrollLabel = $payroll->periode_label;

        $payroll->dailySplits()->delete();
        $payroll->details()->delete();
        $payroll->delete();

        \App\Models\AuditLog::log(
            action: 'PAYROLL_DELETE',
            modelType: \App\Models\PayrollPeriod::class,
            modelId: $payrollId,
            description: "Hapus draft penggajian periode {$payrollLabel} untuk cabang #{$payrollShopId}.",
            shopId: $payrollShopId
        );

        return response()->json(['message' => 'Draft penggajian dihapus.']);
    }

    private function getAccessibleShops()
    {
        return $this->getRoleScopedShops();
    }
}
