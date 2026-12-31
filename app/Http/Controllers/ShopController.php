<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\Corporation;
use App\Models\Investor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class ShopController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        self::ensureShopSchema();
        if (Auth::user()->role == 'investor') {
            $shops = Auth::user()->investor 
                ? Auth::user()->investor->shops()->with(['investors.user', 'operators.user', 'corporation'])->get() 
                : collect();
            return view('shop.investor_index', compact('shops'));
        }

        $shopsQuery = Shop::with(['investors.user', 'operators.user', 'corporation']);
        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            $shopsQuery->whereIn('id', !empty($adminShopIds) ? $adminShopIds : [-1]);
        }
        $shops = $shopsQuery->get();

        if ($request->ajax()) {
            return DataTables::of($shops)
                ->addIndexColumn()
                ->addColumn('total_investasi', function ($row) {
                    $total = $row->investors->sum('pivot.nominal') ?: $row->modal_awal;
                    return 'Rp ' . number_format($total, 0, ',', '.');
                })
                ->addColumn('operators_list', function ($row) {
                    return $row->operators->map(fn($o) => $o->user->short_name ?? $o->user->name)->join(', ') ?: '-';
                })
                ->addColumn('action', function ($row) {
                    $button = '<div class="btn-group" role="group">';
                    $button .= '<a href="' . route('shops.edit', $row->id) . '" class="btn btn-sm btn-outline-primary" title="Edit Pertashop"><i class="fas fa-edit"></i></a>';
                    $button .= '<a href="' . route('shops.investors', $row->id) . '" class="btn btn-sm btn-outline-success ml-1" title="Komposisi Investor"><i class="fas fa-users"></i></a>';
                    $button .= '<a href="' . route('payroll-operator-assignments.index') . '" class="btn btn-sm btn-outline-info ml-1" title="Penugasan Operator"><i class="fas fa-user-tag"></i></a>';
                    $button .= '<button class="btn btn-sm btn-outline-danger ml-1 btn-delete" title="Hapus Pertashop" data-id="' . $row->id . '"><i class="fas fa-trash-alt"></i></button>';
                    $button .= '</div>';
                    return $button;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $totalShopsCount = $shops->count();
        $totalInvestasiAll = $shops->sum(function($s) {
            $invTotal = $s->investors->sum('pivot.nominal');
            return $invTotal > 0 ? $invTotal : ($s->modal_awal ?? 0);
        });
        $totalOperatorsCount = Auth::user()->role === 'admin'
            ? \App\Models\Operator::whereIn('shop_id', $this->getAdminShopIds() ?: [-1])->count()
            : \App\Models\Operator::count();

        return view('shop.index', compact('shops', 'totalShopsCount', 'totalInvestasiAll', 'totalOperatorsCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        self::ensureShopSchema();
        $this->abortIfInvestor();
        if (Auth::user()->role === 'admin') {
            abort(403, 'Hanya Super Admin yang dapat menambah Pertashop baru.');
        }
        $corporations = Corporation::all();
        return view('shop.create', compact('corporations'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        self::ensureShopSchema();
        $this->abortIfInvestor();
        if (Auth::user()->role === 'admin') {
            abort(403, 'Hanya Super Admin yang dapat menambah Pertashop baru.');
        }
        $shop = Shop::create($this->validateShopInput($request));
        $shop->syncInvestorNominalsFromModal();

        return redirect()->route('shops.index')->with('success', 'Data berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Shop $shop)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Shop $shop)
    {
        self::ensureShopSchema();
        $this->abortIfInvestor();
        if (Auth::user()->role === 'admin' && !in_array((int) $shop->id, $this->getAdminShopIds(), true)) {
            abort(403, 'Anda hanya dapat mengakses Pertashop yang Anda kelola.');
        }
        $corporations = Corporation::all();
        return view('shop.edit', compact('shop', 'corporations'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Shop $shop)
    {
        self::ensureShopSchema();
        $this->abortIfInvestor();
        if (Auth::user()->role === 'admin' && !in_array((int) $shop->id, $this->getAdminShopIds(), true)) {
            abort(403, 'Anda hanya dapat mengubah Pertashop yang Anda kelola.');
        }
        $shop->update($this->validateShopInput($request));
        $shop->syncInvestorNominalsFromModal();

        return redirect()->route('shops.index')->with('success', 'Data berhasil diubah');
    }

    private function validateShopInput(Request $request): array
    {
        $validated = $request->validate([
            'nama' => 'required',
            'kode' => 'required',
            'ship_to_number' => 'nullable|string|max:50',
            'sold_to_number' => 'nullable|string|max:50',
            'alamat' => 'required',
            'stik_awal' => 'required',
            'totalisator_awal' => 'required',
            'corporation_id' => 'required',
            'modal_awal' => 'required',
            'kapasitas' => 'required',
            'skala' => 'required',
            'tanggal_mulai_operasional' => 'nullable|date',
            'is_shift_based' => 'nullable|boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_absen_meter' => 'nullable|integer|min:10|max:5000',
        ]);

        if ($request->has('is_shift_based')) {
            $validated['is_shift_based'] = $request->boolean('is_shift_based');
        }
        $validated['radius_absen_meter'] = (int) ($validated['radius_absen_meter'] ?? 50);
        $validated['total_investasi'] = $validated['modal_awal'];

        return $validated;
    }

    public function getModalDetails(Shop $shop)
    {
        $lastReport = \App\Models\MonthlyReport::where('shop_id', $shop->id)
            ->orderBy('id', 'desc')
            ->first();
            
        $lastSaldoModal = $lastReport ? floatval($lastReport->saldo_akhir_modal) : floatval($shop->modal_awal);

        $activePrice = \App\Models\Price::where('shop_id', $shop->id)
            ->where('effective_at', '<=', now())
            ->orderBy('effective_at', 'desc')
            ->first();
        if (!$activePrice) {
            $activePrice = \App\Models\Price::whereNull('shop_id')
                ->where('effective_at', '<=', now())
                ->orderBy('effective_at', 'desc')
                ->first();
        }
        $hargaBeli = $activePrice ? floatval($activePrice->harga_beli) : 0;

        return response()->json([
            'saldo_akhir_modal' => $lastSaldoModal,
            'harga_beli' => $hargaBeli,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Shop $shop)
    {
        $this->abortIfInvestor();
        $shop->delete();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Data berhasil dihapus.']);
        }

        return redirect()->route('shops.index')->with('success', 'Data berhasil dihapus.');
    }

    public function investor(Request $request, Shop $shop)
    {
        $this->abortIfInvestor();
        if ($request->ajax()) {

            $data = $shop->investors->load('user');
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $button = '<button class="btn btn-sm btn-info btn-edit mr-1" title="edit" data-id="' . $row->id . '" data-persentase="' . $row->pivot->persentase . '" data-nama="' . $row->user->name . '"><i class="fa fa-edit"></i></button>';
                    $button .= '<button class="btn btn-sm btn-danger btn-delete" title="hapus" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                    return $button;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $investors = Investor::whereDoesntHave('shops', function ($query) use ($shop) {
            $query->where('shop_id', $shop->id);
        })->get();

        return view('shop.investors', compact('shop', 'investors'));
    }

    public function investorStore(Request $request, Shop $shop)
    {
        $this->abortIfInvestor();
        $request->validate([
            'investor_id' => 'required',
            'persentase'  => 'required|numeric|min:0',
        ]);

        $modalAwal = floatval($shop->modal_awal);
        $nominal = round(($request->persentase / 100) * $modalAwal, 2);

        $shop->investors()->attach([
            $request->investor_id => [
                'persentase'     => $request->persentase,
                'nominal'        => $nominal,
                'investasi_awal' => $nominal,
            ]
        ]);

        $shop->syncTotalInvestasiFromInvestors();

        return response()->json(['message' => 'Investor berhasil ditambahkan ke Pertashop.']);
    }

    public function investorUpdate(Request $request, Shop $shop)
    {
        $this->abortIfInvestor();
        $request->validate([
            'id'         => 'required',
            'persentase' => 'required|numeric|min:0',
        ]);

        $modalAwal = floatval($shop->modal_awal);
        $nominal = round(($request->persentase / 100) * $modalAwal, 2);

        $shop->investors()->updateExistingPivot($request->id, [
            'persentase'     => $request->persentase,
            'nominal'        => $nominal,
            'investasi_awal' => $nominal,
        ]);

        $shop->syncTotalInvestasiFromInvestors();

        return response()->json(['message' => 'Persentase investasi berhasil diupdate.']);
    }

    public function investorDestroy(Request $request, Shop $shop)
    {
        $this->abortIfInvestor();
        $shop->investors()->detach($request->id);
        $shop->syncTotalInvestasiFromInvestors();

        return response()->json(['message' => 'Investor berhasil dihapus dari Pertashop.']);
    }

    public function toggleStatus(Request $request, Shop $shop)
    {
        $this->abortIfInvestor();
        $isActive = $request->input('is_active');
        $shop->is_active = $isActive !== null ? (bool)$isActive : !$shop->is_active;
        $shop->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'is_active' => (bool)$shop->is_active,
                'message' => 'Status Pertashop berhasil diperbarui'
            ]);
        }

        return redirect()->back()->with('success', 'Status Pertashop berhasil diubah');
    }

    /**
     * Self-healing kolom is_shift_based pada tabel shops untuk cPanel tanpa SSH.
     */
    public static function ensureShopSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (Schema::hasTable('shops')) {
                Schema::table('shops', function ($table) {
                    if (!Schema::hasColumn('shops', 'is_shift_based')) {
                        $table->boolean('is_shift_based')->nullable()->after('skala');
                    }
                    if (!Schema::hasColumn('shops', 'ship_to_number')) {
                        $table->string('ship_to_number', 50)->nullable()->after('kode');
                    }
                    if (!Schema::hasColumn('shops', 'sold_to_number')) {
                        $table->string('sold_to_number', 50)->nullable()->after('ship_to_number');
                    }
                    if (!Schema::hasColumn('shops', 'latitude')) {
                        $table->decimal('latitude', 10, 7)->nullable();
                    }
                    if (!Schema::hasColumn('shops', 'longitude')) {
                        $table->decimal('longitude', 10, 7)->nullable();
                    }
                    if (!Schema::hasColumn('shops', 'radius_absen_meter')) {
                        $table->integer('radius_absen_meter')->default(50);
                    }
                });
            }
        } catch (\Throwable $e) {
            Log::error('Gagal ensureShopSchema: ' . $e->getMessage());
        }
    }
}
