<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Shop;
use App\Models\Incoming;
use App\Models\Operator;
use App\Models\Purchase;
use App\Models\SoOrderTrip;
use App\Helpers\AstmTable53;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\Facades\DataTables;

class IncomingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {

            if (Auth::user()->role == 'admin') {
                $admin_shops = $this->getAdminShopIds();
                $shop_id = $request->input('shop_id');
                if (!$shop_id || !in_array((int) $shop_id, $admin_shops, true)) {
                    $shop_id = $admin_shops[0] ?? -1;
                }
            } elseif (Auth::user()->role == 'operator') {
                $shop_id = Auth::user()->operator?->shop_id ?? -1;
            } elseif (Auth::user()->role == 'investor') {
                $investor_shops = Auth::user()->investor?->shops->pluck('id')->toArray() ?? [];
                $shop_id = $request->input('shop_id');
                if (!$shop_id || !in_array($shop_id, $investor_shops)) {
                    $shop_id = reset($investor_shops) ?: -1;
                }
            } else {
                $shop_id = $request->input('shop_id', 1);
            }

            $data = Incoming::with(['purchase.supplier', 'operator.user', 'shop'])->where('shop_id', $shop_id)->latest()->get();

            return Datatables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) use ($data) {
                    if (Auth::user()->role == 'investor') return '';

                    if (Auth::user()->role == 'operator') {
                        $lastRow = $data->first(); // Mendapatkan data terakhir dari koleksi
                        $button = '';

                        if ($row->operator_id === Auth::user()->operator?->id) {
                            if ($this->isLockedPastMidnightForOperator($row)) {
                                $button = '<span class="badge badge-secondary" title="Terkunci setelah pukul 23:59 WIB"><i class="fa fa-lock mr-1"></i>Terkunci (&gt;23:59)</span>';
                            } elseif ($lastRow && $row->id === $lastRow->id) {
                                $button = '<a href="' . route('incomings.edit', $row->id) . '" class="btn btn-sm btn-info" title="Edit"><i class="fa fa-edit"></i></a>';
                                $button .= ' <button class="btn btn-sm btn-danger btn-delete" title="hapus" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                            }
                        }
                    } else {
                        $button = '<a href="' . route('incomings.edit', $row->id) . '" class="btn btn-sm btn-info" title="Edit"><i class="fa fa-edit"></i></a>';
                        $button .= ' <button class="btn btn-sm btn-danger btn-delete" title="hapus" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                    }

                    return $button;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $shops = $this->getRoleScopedShops();
        return view('incoming.index', compact('shops'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $operator = Auth::user()->operator;
        $adminShopId = Auth::user()->role === 'admin'
            ? $this->resolveAdminShopId($request->filled('shop_id') ? (int) $request->input('shop_id') : null)
            : null;
        $shop = $operator?->shop ?? ($adminShopId ? Shop::find($adminShopId) : (Shop::find($request->input('shop_id')) ?? Shop::first()));
        if (!$shop) {
            return redirect()->route('incomings.index')->with('error', 'Tidak ada data outlet.');
        }

        $purchases = Purchase::with('supplier')
            ->where('shop_id', $shop->id)
            ->get()->where('sisa', '>', 0);

        // Multi-trip SO: ambil semua trip PENDING untuk pertashop ini
        $pendingSoTrips = SoOrderTrip::with('soOrder.supplier')
            ->whereHas('soOrder', function ($q) use ($shop) {
                $q->where('shop_id', $shop->id)
                  ->whereIn('status', ['PENDING', 'PARTIAL']);
            })
            ->where('status', 'PENDING')
            ->orderBy('estimated_delivery_date')
            ->get();

        $incoming = $operator ? Incoming::where('operator_id', $operator->id)
            ->whereDate('created_at', Carbon::now()->format('Y-m-d'))->first() : null;
        return view('incoming.create', compact('purchases', 'shop', 'pendingSoTrips'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $customMessages = [
            'required' => ':attribute wajib diisi.',
        ];
        $validated = $request->validate([
            'incoming_date' => 'required|date',
            'purchase_id' => 'nullable|numeric',
            'so_order_trip_id' => 'nullable|numeric|exists:so_order_trips,id',
            'sopir' => 'required|string',
            'no_polisi' => 'required|string',
            'asal_pengirim' => 'nullable|string',
            'maos_volume' => 'nullable|numeric',
            'maos_suhu' => 'nullable|numeric',
            'maos_density' => 'nullable|numeric',
            'jam_tiba' => 'nullable',
            'jam_berangkat' => 'nullable',
            'stock_terima_bbm' => 'nullable|numeric',
            'dens_temp' => 'nullable|string',
            'stik_awal' => 'required|numeric',
            'stik_akhir' => 'required|numeric',
            'penerimaan_real' => 'nullable|numeric',
            'terima_volume' => 'nullable|numeric',
            'terima_suhu' => 'nullable|numeric',
            'terima_density' => 'nullable|numeric',
        ], $customMessages);

        // Validasi: harus ada purchase_id ATAU so_order_trip_id
        if (empty($validated['purchase_id']) && empty($validated['so_order_trip_id'])) {
            return back()->withErrors(['purchase_id' => 'Pilih salah satu: No. SO (legacy) atau SO Trip.'])->withInput();
        }

        if (!Auth::user()->operator) {
            return back()->withErrors(['operator' => 'Hanya akun operator yang memiliki profil aktif yang dapat mencatat penerimaan BBM.'])->withInput();
        }
        $validated['created_at'] = Carbon::now()->format('Y-m-d H:i');
        $validated['shop_id'] = Auth::user()->operator->shop_id;
        $validated['operator_id'] = Auth::user()->operator->id;

        $penerimaan_real = $request->penerimaan_real;
        $purchase = null;
        $soTrip = null;

        // ── Handle SO Order Trip (Multi-Trip) ────────────────────────────
        if (!empty($validated['so_order_trip_id'])) {
            $soTrip = SoOrderTrip::with('soOrder')->find($validated['so_order_trip_id']);

            if ($soTrip && $soTrip->status === 'PENDING') {
                $validated['volume'] = $soTrip->quantity_liter;

                // Jika tidak ada purchase_id, simpan referensi ke SO trip
                if (empty($validated['purchase_id'])) {
                    unset($validated['purchase_id']);
                }
            }
        }
        // ── Handle Legacy Purchase SO ────────────────────────────────────
        elseif (!empty($validated['purchase_id'])) {
            $purchase = Purchase::find($validated['purchase_id']);
            if ($purchase) {
                $validated['volume'] = $purchase->volume;
            }
        }

        // Remove so_order_trip_id dari validated karena bukan kolom di tabel incomings
        $soTripId = $validated['so_order_trip_id'] ?? null;
        unset($validated['so_order_trip_id']);

        $incoming = Incoming::create($validated);

        // Calculate losses/gain
        if ($purchase && $penerimaan_real !== null) {
            $incoming->losses_gain = $penerimaan_real - $purchase->volume;
        } elseif ($soTrip && $penerimaan_real !== null) {
            $incoming->losses_gain = $penerimaan_real - $soTrip->quantity_liter;
        }

        // Calculate density at 15C and Pertamax validity
        if ($request->terima_density !== null && $request->terima_suhu !== null) {
            $density15c = AstmTable53::getDensity15C($request->terima_density, $request->terima_suhu);
            $incoming->density_15c = $density15c;
            $incoming->is_pertamax = ($request->terima_density >= 0.700 && $request->terima_density <= 0.759);
        }

        $incoming->save();

        // ── Tandai SO Trip sebagai RECEIVED ──────────────────────────────
        if ($soTrip && $soTrip->status === 'PENDING') {
            $soTrip->markAsReceived(null, $incoming->id);
        }

        // Invalidate dashboard cache agar data stok langsung ter-update
        $this->invalidateDashboardCache($validated['shop_id']);

        return to_route('incomings.index')->with('success', 'Data penerimaan berhasil disimpan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Incoming $incoming)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Incoming $incoming)
    {
        $this->authorizeIncomingAccess($incoming);
        if ($this->isLockedPastMidnightForOperator($incoming)) {
            abort(403, 'Data penerimaan yang sudah melewati pukul 23:59 WIB pada hari tersebut terkunci bagi Operator.');
        }

        $shop = $incoming->shop ?? $incoming->operator?->shop;
        $purchases = Purchase::with('supplier')->where('shop_id', $shop->id)->get()->filter(function ($value, int $key) use ($incoming) {
            return $value->sisa > 0 || $value->id == $incoming->purchase_id;
        });

        return view('incoming.edit', compact('purchases', 'shop', 'incoming'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Incoming $incoming)
    {
        $this->authorizeIncomingAccess($incoming);
        if ($this->isLockedPastMidnightForOperator($incoming)) {
            abort(403, 'Data penerimaan yang sudah melewati pukul 23:59 WIB pada hari tersebut terkunci bagi Operator.');
        }
        $customMessages = [
            'required' => ':attribute wajib diisi.',
        ];
        $validated = $request->validate([
            'incoming_date' => 'required|date',
            'purchase_id' => 'required|numeric',
            'sopir' => 'required|string',
            'no_polisi' => 'required|string',
            'asal_pengirim' => 'nullable|string',
            'maos_volume' => 'nullable|numeric',
            'maos_suhu' => 'nullable|numeric',
            'maos_density' => 'nullable|numeric',
            'jam_tiba' => 'nullable',
            'jam_berangkat' => 'nullable',
            'stock_terima_bbm' => 'nullable|numeric',
            'dens_temp' => 'nullable|string',
            'stik_awal' => 'required|numeric',
            'stik_akhir' => 'required|numeric',
            'penerimaan_real' => 'nullable|numeric',
            'terima_volume' => 'nullable|numeric',
            'terima_suhu' => 'nullable|numeric',
            'terima_density' => 'nullable|numeric',
        ], $customMessages);

        $penerimaan_real = $request->penerimaan_real;

        // Calculate losses/gain & update volume to close SO
        $purchase = Purchase::find($request->purchase_id);
        if ($purchase) {
            $validated['volume'] = $purchase->volume;
            if ($penerimaan_real !== null) {
                $validated['losses_gain'] = $penerimaan_real - $purchase->volume;
            }
        }

        // Calculate density at 15C and Pertamax validity
        if ($request->terima_density !== null && $request->terima_suhu !== null) {
            $density15c = AstmTable53::getDensity15C($request->terima_density, $request->terima_suhu);
            $validated['density_15c'] = $density15c;
            $validated['is_pertamax'] = ($request->terima_density >= 0.700 && $request->terima_density <= 0.759);
        }

        $incoming->update($validated);

        AuditLog::log(
            'INCOMING_UPDATE',
            Incoming::class,
            $incoming->id,
            "Memperbarui data penerimaan #{$incoming->id}.",
            null,
            null,
            (int) $incoming->shop_id
        );

        // Invalidate dashboard cache agar data stok langsung ter-update
        $this->invalidateDashboardCache($incoming->shop_id);

        return to_route('incomings.index')->with('success', 'Data penerimaan berhasil diubah.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Incoming $incoming)
    {
        $this->authorizeIncomingAccess($incoming);
        if ($this->isLockedPastMidnightForOperator($incoming)) {
            abort(403, 'Data penerimaan yang sudah melewati pukul 23:59 WIB pada hari tersebut terkunci bagi Operator.');
        }

        $shopId = $incoming->shop_id;
        $incomingId = $incoming->id;
        $incoming->delete();
        $this->invalidateDashboardCache($shopId);

        AuditLog::log(
            'INCOMING_DELETE',
            Incoming::class,
            $incomingId,
            "Menghapus data penerimaan #{$incomingId}.",
            null,
            null,
            (int) $shopId
        );

        return response()->json([
            'message' => 'Data penerimaan telah dihapus.'
        ]);
    }

    private function authorizeIncomingAccess(Incoming $incoming): void
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada penerimaan.');
        $user = Auth::user();
        if ($user?->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $incoming->shop_id);
        } elseif ($user?->role === 'operator') {
            $myOpId = (int) ($user->operator?->id ?? 0);
            if ($myOpId <= 0 || (int) $incoming->operator_id !== $myOpId) {
                abort(403, 'Operator hanya dapat mengakses data penerimaan miliknya sendiri.');
            }
        }
    }

    private function isLockedPastMidnightForOperator(Incoming $incoming): bool
    {
        if (Auth::user()?->role !== 'operator') {
            return false;
        }

        $dateValue = $incoming->incoming_date ?: $incoming->created_at;
        if (!$dateValue) {
            return false;
        }

        $deadline = Carbon::parse($dateValue, 'Asia/Jakarta')->endOfDay();
        return Carbon::now('Asia/Jakarta')->greaterThan($deadline);
    }

    /**
     * Invalidate semua cache dashboard terkait shop tertentu.
     */
    private function invalidateDashboardCache(int $shopId): void
    {
        foreach (['month', 'week', 'day'] as $filter) {
            Cache::forget('dashboard_data_' . $shopId . '_' . $filter);
            Cache::forget('dashboard_data_all_' . $filter);
        }
    }
}
