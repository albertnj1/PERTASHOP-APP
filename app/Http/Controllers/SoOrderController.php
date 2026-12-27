<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Shop;
use App\Models\SoOrder;
use App\Models\Supplier;
use App\Models\SoOrderTrip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class SoOrderController extends Controller
{
    /**
     * Display a listing of SO Orders with DataTables.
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
            } else {
                $shop_id = $request->input('shop_id');
                if (!$shop_id) {
                    $shop_id = Shop::first()?->id ?? 1;
                }
            }

            $data = SoOrder::where('shop_id', $shop_id)
                ->with(['supplier', 'trips'])
                ->latest()
                ->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('trips_info', function ($row) {
                    $received = $row->trips->where('status', 'RECEIVED')->count();
                    $total = $row->total_trips;
                    $badgeClass = $received === $total ? 'badge-success' : ($received > 0 ? 'badge-warning' : 'badge-secondary');
                    return "<span class=\"badge {$badgeClass}\">{$received}/{$total} Trip</span>";
                })
                ->addColumn('status_label', function ($row) {
                    $map = [
                        'PENDING'   => '<span class="badge badge-secondary">PENDING</span>',
                        'PARTIAL'   => '<span class="badge badge-warning">PARTIAL</span>',
                        'COMPLETED' => '<span class="badge badge-success">COMPLETED</span>',
                    ];
                    return $map[$row->status] ?? $row->status;
                })
                ->addColumn('action', function ($row) {
                    if (Auth::user()->role == 'investor') return '';

                    $btn = '<a href="' . route('so-orders.show', $row->id) . '" class="btn btn-sm btn-outline-primary" title="Detail"><i class="fa fa-eye"></i></a>';
                    $btn .= ' <a href="' . route('so-orders.edit', $row->id) . '" class="btn btn-sm btn-info" title="Edit"><i class="fa fa-edit"></i></a>';

                    if ($row->status === 'PENDING') {
                        $btn .= ' <button class="btn btn-sm btn-danger btn-delete-so" title="Hapus" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                    }

                    return $btn;
                })
                ->rawColumns(['trips_info', 'status_label', 'action'])
                ->make(true);
        }

        $shops = $this->getRoleScopedShops();
        $suppliers = Supplier::all();
        return view('so_orders.index', compact('shops', 'suppliers'));
    }

    /**
     * Show the form for creating a new SO Order.
     */
    public function create()
    {
        $suppliers = Supplier::all();
        $shops = $this->getRoleScopedShops();
        return view('so_orders.create', compact('suppliers', 'shops'));
    }

    /**
     * Store a newly created SO Order with N trips inside a DB transaction.
     */
    public function store(Request $request)
    {
        $request->validate([
            'shop_id'               => 'required|exists:shops,id',
            'order_date'            => 'required|date',
            'supplier_id'           => 'required|exists:suppliers,id',
            'so_number'             => 'required|string|max:100',
            'lo_number'             => 'nullable|string|max:100',
            'total_quantity_liter'  => 'required|numeric|min:1',
            'total_amount'          => 'required|numeric|min:0',
            'total_trips'           => 'required|integer|min:1|max:20',
            'trips'                 => 'required|array|min:1',
            'trips.*.estimated_delivery_date' => 'required|date',
            'trips.*.quantity_liter'          => 'required|numeric|min:1',
        ], [
            'required' => ':attribute wajib diisi.',
            'trips.required' => 'Data trip pengiriman wajib diisi.',
            'trips.*.estimated_delivery_date.required' => 'Tanggal kirim untuk setiap trip wajib diisi.',
            'trips.*.quantity_liter.required' => 'Volume liter untuk setiap trip wajib diisi.',
        ]);

        // Validasi total volume trips = total_quantity_liter (dengan toleransi pembulatan <= 0.1 L)
        $tripsInput = array_values($request->trips);
        $totalTripVolume = collect($tripsInput)->sum(fn ($t) => floatval($t['quantity_liter']));
        $totalOrderVolume = floatval($request->total_quantity_liter);
        $diff = round($totalTripVolume - $totalOrderVolume, 4);

        if ($diff > 0.1) {
            return back()->withErrors([
                'trips' => "Total volume seluruh trip ({$totalTripVolume} L) melebihi Total Kuantitas Order ({$totalOrderVolume} L)."
            ])->withInput();
        }
        if ($diff < -0.1) {
            return back()->withErrors([
                'trips' => "Total volume seluruh trip ({$totalTripVolume} L) kurang dari Total Kuantitas Order ({$totalOrderVolume} L)."
            ])->withInput();
        }

        // Auto-koreksi selisih pembulatan kecil pada trip terakhir agar total tepat sama
        if (abs($diff) > 0 && count($tripsInput) > 0) {
            $lastIdx = count($tripsInput) - 1;
            $adjusted = round(floatval($tripsInput[$lastIdx]['quantity_liter']) - $diff, 2);
            if ($adjusted > 0) {
                $tripsInput[$lastIdx]['quantity_liter'] = $adjusted;
            }
        }

        $loNumber = filled($request->lo_number) ? trim($request->lo_number) : null;

        DB::transaction(function () use ($request, $totalOrderVolume, $tripsInput, $loNumber) {
            $soOrder = SoOrder::create([
                'shop_id'              => $request->shop_id,
                'order_date'           => $request->order_date,
                'supplier_id'          => $request->supplier_id,
                'so_number'            => $request->so_number,
                'lo_number'            => $loNumber,
                'total_quantity_liter' => $request->total_quantity_liter,
                'total_amount'         => $request->total_amount,
                'total_trips'          => count($tripsInput),
                'status'               => 'PENDING',
            ]);

            foreach ($tripsInput as $index => $tripData) {
                SoOrderTrip::create([
                    'so_order_id'             => $soOrder->id,
                    'trip_number'             => $index + 1,
                    'estimated_delivery_date' => $tripData['estimated_delivery_date'],
                    'quantity_liter'          => $tripData['quantity_liter'],
                    'status'                  => 'PENDING',
                ]);
            }

            // Sinkron otomatis 1x input ke tabel purchases untuk laporan keuangan (Cashflow/Modal/Laba)
            if (Schema::hasTable('purchases')) {
                $existsPurchase = Purchase::where('shop_id', $request->shop_id)
                    ->where('no_so', $request->so_number)
                    ->exists();

                if (!$existsPurchase) {
                    $totalAmount = floatval($request->total_amount);
                    $vol = floatval($totalOrderVolume);
                    Purchase::create([
                        'shop_id'              => $request->shop_id,
                        'supplier_id'          => $request->supplier_id,
                        'purchase_date'        => $request->order_date,
                        'delivery_date'        => $request->trips[0]['estimated_delivery_date'] ?? $request->order_date,
                        'no_so'                => $request->so_number,
                        'no_lo'                => $loNumber,
                        'trip'                 => $request->total_trips > 1 ? '1-' . $request->total_trips : '1',
                        'volume'               => $vol,
                        'total_bayar'          => $totalAmount,
                        'catatan_debit_credit' => 0,
                        'total_kotor'          => $totalAmount,
                        'persen_net'           => 85.06,
                        'persen_ppn'           => 10.11,
                        'persen_pph'           => 0.23,
                        'persen_pbbkb'         => 4.60,
                        'total_nett'           => $totalAmount * 0.8506,
                        'pajak_ppn'            => $totalAmount * 0.1011,
                        'pajak_pph'            => $totalAmount * 0.0023,
                        'pajak_pbbkb'          => $totalAmount * 0.0460,
                        'harga_satuan'         => $vol > 0 ? ($totalAmount / $vol) : 0,
                        'created_at'           => now(),
                    ]);
                }
            }
        });

        return to_route('so-orders.index')->with('success', 'Order SO berhasil dibuat (' . $request->total_trips . ' trip) dan otomatis tercatat di Pembelian.');
    }

    /**
     * Display the specified SO Order detail.
     */
    public function show(SoOrder $soOrder)
    {
        $soOrder->load(['shop', 'supplier', 'trips.incoming', 'trips.dailyReport']);
        return view('so_orders.show', compact('soOrder'));
    }

    /**
     * Show the form for editing the SO Order.
     */
    public function edit(SoOrder $soOrder)
    {
        $soOrder->load('trips');
        $suppliers = Supplier::all();
        $shops = Shop::all();
        return view('so_orders.edit', compact('soOrder', 'suppliers', 'shops'));
    }

    /**
     * Update the specified SO Order.
     * Fleksibel: jika sebagian trip sudah RECEIVED, trip tersebut dipertahankan dan sisa trip PENDING dapat disesuaikan.
     */
    public function update(Request $request, SoOrder $soOrder)
    {
        $request->validate([
            'shop_id'               => 'required|exists:shops,id',
            'order_date'            => 'required|date',
            'supplier_id'           => 'required|exists:suppliers,id',
            'so_number'             => 'required|string|max:100',
            'lo_number'             => 'nullable|string|max:100',
            'total_quantity_liter'  => 'required|numeric|min:1',
            'total_amount'          => 'required|numeric|min:0',
            'total_trips'           => 'required|integer|min:1|max:20',
            'trips'                 => 'required|array|min:1',
            'trips.*.estimated_delivery_date' => 'required|date',
            'trips.*.quantity_liter'          => 'required|numeric|min:1',
        ]);

        $receivedTrips = $soOrder->trips()->where('status', 'RECEIVED')->orderBy('trip_number')->get();
        $receivedCount = $receivedTrips->count();
        $receivedVolume = $receivedTrips->sum(fn ($t) => floatval($t->quantity_liter));

        $tripsInput = array_values($request->trips);
        $totalOrderVolume = floatval($request->total_quantity_liter);

        $loNumber = filled($request->lo_number) ? trim($request->lo_number) : null;
        $oldSoNumber = $soOrder->so_number;

        if ($receivedCount > 0) {
            $pendingInputs = array_slice($tripsInput, $receivedCount);
            if (count($pendingInputs) === 0 && abs($receivedVolume - $totalOrderVolume) > 0.1) {
                return back()->withErrors([
                    'trips' => "Sudah ada {$receivedCount} trip diterima ({$receivedVolume} L), tambahkan trip sisa untuk memenuhi {$totalOrderVolume} L."
                ])->withInput();
            }

            $pendingVolume = collect($pendingInputs)->sum(fn ($t) => floatval($t['quantity_liter']));
            $combinedVolume = $receivedVolume + $pendingVolume;
            $diff = round($combinedVolume - $totalOrderVolume, 4);

            if ($diff > 0.1) {
                return back()->withErrors([
                    'trips' => "Total volume trip diterima + trip sisa ({$combinedVolume} L) melebihi Total Kuantitas Order ({$totalOrderVolume} L)."
                ])->withInput();
            }
            if ($diff < -0.1) {
                return back()->withErrors([
                    'trips' => "Total volume trip diterima + trip sisa ({$combinedVolume} L) kurang dari Total Kuantitas Order ({$totalOrderVolume} L)."
                ])->withInput();
            }

            if (abs($diff) > 0 && count($pendingInputs) > 0) {
                $lastIdx = count($pendingInputs) - 1;
                $adjusted = round(floatval($pendingInputs[$lastIdx]['quantity_liter']) - $diff, 2);
                if ($adjusted > 0) {
                    $pendingInputs[$lastIdx]['quantity_liter'] = $adjusted;
                }
            }

            DB::transaction(function () use ($request, $soOrder, $receivedCount, $pendingInputs, $loNumber, $oldSoNumber) {
                $soOrder->update([
                    'shop_id'              => $request->shop_id,
                    'order_date'           => $request->order_date,
                    'supplier_id'          => $request->supplier_id,
                    'so_number'            => $request->so_number,
                    'lo_number'            => $loNumber,
                    'total_quantity_liter' => $request->total_quantity_liter,
                    'total_amount'         => $request->total_amount,
                    'total_trips'          => $receivedCount + count($pendingInputs),
                ]);

                if (Schema::hasTable('purchases')) {
                    Purchase::where('shop_id', $soOrder->shop_id)
                        ->where('no_so', $oldSoNumber)
                        ->update([
                            'no_so' => $request->so_number,
                            'no_lo' => $loNumber,
                        ]);
                }

                $soOrder->trips()->where('status', '!=', 'RECEIVED')->delete();

                foreach ($pendingInputs as $idx => $tripData) {
                    SoOrderTrip::create([
                        'so_order_id'             => $soOrder->id,
                        'trip_number'             => $receivedCount + $idx + 1,
                        'estimated_delivery_date' => $tripData['estimated_delivery_date'],
                        'quantity_liter'          => $tripData['quantity_liter'],
                        'status'                  => 'PENDING',
                    ]);
                }

                $soOrder->syncStatus();
            });

            return to_route('so-orders.index')->with('success', 'Order SO berhasil diperbarui (trip sisa disesuaikan).');
        }

        // Validasi total volume (dengan toleransi pembulatan <= 0.1 L)
        $totalTripVolume = collect($tripsInput)->sum(fn ($t) => floatval($t['quantity_liter']));
        $diff = round($totalTripVolume - $totalOrderVolume, 4);

        if ($diff > 0.1) {
            return back()->withErrors([
                'trips' => "Total volume seluruh trip ({$totalTripVolume} L) melebihi Total Kuantitas Order ({$totalOrderVolume} L)."
            ])->withInput();
        }
        if ($diff < -0.1) {
            return back()->withErrors([
                'trips' => "Total volume seluruh trip ({$totalTripVolume} L) kurang dari Total Kuantitas Order ({$totalOrderVolume} L)."
            ])->withInput();
        }

        if (abs($diff) > 0 && count($tripsInput) > 0) {
            $lastIdx = count($tripsInput) - 1;
            $adjusted = round(floatval($tripsInput[$lastIdx]['quantity_liter']) - $diff, 2);
            if ($adjusted > 0) {
                $tripsInput[$lastIdx]['quantity_liter'] = $adjusted;
            }
        }

        DB::transaction(function () use ($request, $soOrder, $tripsInput, $loNumber, $oldSoNumber) {
            $soOrder->update([
                'shop_id'              => $request->shop_id,
                'order_date'           => $request->order_date,
                'supplier_id'          => $request->supplier_id,
                'so_number'            => $request->so_number,
                'lo_number'            => $loNumber,
                'total_quantity_liter' => $request->total_quantity_liter,
                'total_amount'         => $request->total_amount,
                'total_trips'          => count($tripsInput),
            ]);

            if (Schema::hasTable('purchases')) {
                Purchase::where('shop_id', $soOrder->shop_id)
                    ->where('no_so', $oldSoNumber)
                    ->update([
                        'no_so' => $request->so_number,
                        'no_lo' => $loNumber,
                    ]);
            }

            // Hapus trips lama & buat ulang
            $soOrder->trips()->delete();

            foreach ($tripsInput as $index => $tripData) {
                SoOrderTrip::create([
                    'so_order_id'             => $soOrder->id,
                    'trip_number'             => $index + 1,
                    'estimated_delivery_date' => $tripData['estimated_delivery_date'],
                    'quantity_liter'          => $tripData['quantity_liter'],
                    'status'                  => 'PENDING',
                ]);
            }
        });

        return to_route('so-orders.index')->with('success', 'Order SO berhasil diperbarui.');
    }

    /**
     * Remove the specified SO Order.
     * Hanya bisa hapus jika status PENDING (belum ada trip diterima).
     */
    public function destroy(SoOrder $soOrder)
    {
        $hasReceived = $soOrder->trips()->where('status', 'RECEIVED')->exists();
        if ($hasReceived) {
            return response()->json([
                'message' => 'Tidak dapat menghapus Order SO yang sudah memiliki trip diterima.'
            ], 422);
        }

        $soOrder->delete(); // Cascade deletes trips

        return response()->json([
            'message' => 'Order SO berhasil dihapus.'
        ]);
    }

    /**
     * API: Mengambil daftar trip PENDING untuk Pertashop tertentu.
     * Digunakan oleh halaman Operator Penerimaan BBM.
     */
    public function pendingTripsForShop(Request $request)
    {
        $shopId = $request->input('shop_id');

        if (!$shopId) {
            return response()->json([]);
        }

        $pendingTrips = SoOrderTrip::with('soOrder.supplier')
            ->whereHas('soOrder', function ($q) use ($shopId) {
                $q->where('shop_id', $shopId)
                  ->whereIn('status', ['PENDING', 'PARTIAL']);
            })
            ->where('status', 'PENDING')
            ->orderBy('estimated_delivery_date')
            ->get()
            ->map(function ($trip) {
                return [
                    'id'              => $trip->id,
                    'so_order_id'     => $trip->so_order_id,
                    'trip_number'     => $trip->trip_number,
                    'total_trips'     => $trip->soOrder->total_trips,
                    'so_number'       => $trip->soOrder->so_number,
                    'supplier'        => $trip->soOrder->supplier->nama ?? '-',
                    'quantity_liter'  => $trip->quantity_liter,
                    'delivery_date'   => $trip->estimated_delivery_date->format('d/m/Y'),
                    'label'           => $trip->dropdown_label,
                ];
            });

        return response()->json($pendingTrips);
    }
}
