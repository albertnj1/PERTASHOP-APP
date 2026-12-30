<?php

namespace App\Http\Controllers;

use App\Models\Operator;
use App\Models\PayrollOperatorAssignment;
use App\Models\PayrollSystem;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayrollOperatorAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $shops = $this->getAccessibleShops();

        $query = PayrollOperatorAssignment::with(['operator.user', 'shop', 'payrollSystem'])
            ->latest();

        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            $query->whereIn('shop_id', !empty($adminShopIds) ? $adminShopIds : [-1]);
            if ($request->filled('shop_id')) {
                $this->ensureAdminOwnsShop((int) $request->shop_id);
                $query->where('shop_id', (int) $request->shop_id);
            }
        } elseif ($request->filled('shop_id')) {
            $query->where('shop_id', $request->shop_id);
        }

        $assignments = $query->get();

        return view('payroll_operator_assignments.index', compact('assignments', 'shops'));
    }

    public function create()
    {
        $shops    = $this->getAccessibleShops();
        $operators = collect();
        $systems  = collect();

        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            $operators = !empty($adminShopIds) ? Operator::with('user')->whereIn('shop_id', $adminShopIds)->get() : collect();
            $systems   = !empty($adminShopIds) ? PayrollSystem::whereIn('shop_id', $adminShopIds)->where('aktif', true)->get() : collect();
        }

        return view('payroll_operator_assignments.create', compact('shops', 'operators', 'systems'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'operator_id'       => 'required|exists:operators,id',
            'shop_id'           => 'required|exists:shops,id',
            'payroll_system_id' => 'required|exists:payroll_systems,id',
            'tanggal_mulai'     => 'required|date',
            'tanggal_selesai'   => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        // Pastikan sistem penggajian yang dipilih milik toko yang sama
        $system = PayrollSystem::find($validated['payroll_system_id']);
        if ($system->shop_id != $validated['shop_id']) {
            return back()->withErrors(['payroll_system_id' => 'Sistem penggajian tidak sesuai dengan toko yang dipilih.'])->withInput();
        }

        // Tutup assignment aktif sebelumnya (jika ada) agar tidak overlap
        PayrollOperatorAssignment::where('operator_id', $validated['operator_id'])
            ->where('shop_id', $validated['shop_id'])
            ->whereNull('tanggal_selesai')
            ->update(['tanggal_selesai' => date('Y-m-d', strtotime($validated['tanggal_mulai'] . ' -1 day'))]);

        PayrollOperatorAssignment::create($validated);

        return redirect()->route('payroll-operator-assignments.index')
            ->with('success', 'Operator berhasil di-assign ke sistem penggajian.');
    }

    public function destroy(PayrollOperatorAssignment $payrollOperatorAssignment)
    {
        $payrollOperatorAssignment->delete();
        return response()->json(['message' => 'Assignment dihapus.']);
    }

    /**
     * AJAX: Ambil operator per toko (untuk dropdown/tabel dinamis).
     */
    public function operatorsByShop(Shop $shop)
    {
        if (auth()->user()?->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $shop->id);
        }

        $hasIsActive = \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_active');
        $operators = Operator::with('user')
            ->where('shop_id', $shop->id)
            ->get()
            ->map(function ($op) use ($hasIsActive) {
                $isActive = $hasIsActive ? (bool) ($op->user?->is_active ?? true) : true;
                return [
                    'id'        => $op->id,
                    'name'      => $op->user?->name ?? ('Operator #' . $op->id),
                    'is_active' => $isActive,
                    'status'    => $isActive ? 'Aktif' : 'Nonaktif',
                ];
            })
            ->values();

        return response()->json($operators);
    }

    /**
     * Simpan assignment operator secara bulk (backwards-compatible dengan view lama).
     */
    public function bulk(Request $request)
    {
        $assignments = $request->input('assignments', []);
        if (is_array($assignments)) {
            foreach ($assignments as $operatorId => $systemId) {
                if (empty($systemId)) {
                    continue;
                }
                $operator = Operator::find($operatorId);
                if ($operator) {
                    PayrollOperatorAssignment::updateOrCreate(
                        ['operator_id' => $operator->id],
                        [
                            'payroll_system_id' => $systemId,
                            'shop_id'           => $operator->shop_id,
                        ]
                    );
                }
            }
        }

        return back()->with('success', 'Pengaturan assignment operator berhasil disimpan.');
    }

    private function getAccessibleShops()
    {
        return $this->getRoleScopedShops();
    }
}
