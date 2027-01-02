<?php

namespace App\Http\Controllers;

use App\Models\Operator;
use App\Models\OvertimeRequest;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class OvertimeRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $this->ensureTableExists();

        $selectedMonth = $request->input('bulan', Carbon::now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        [$year, $month] = explode('-', $selectedMonth);

        if ($user->role === 'operator') {
            $operator = $user->operator;
            if (!$operator) {
                return redirect()->route('dashboard')->with('error', 'Profil operator tidak ditemukan.');
            }

            $requests = OvertimeRequest::with(['shop', 'approver'])
                ->where('operator_id', $operator->id)
                ->whereYear('tanggal', $year)
                ->whereMonth('tanggal', $month)
                ->orderBy('tanggal', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            return view('overtime_requests.index', [
                'isOperator' => true,
                'operator' => $operator,
                'requests' => $requests,
                'selectedMonth' => $selectedMonth,
                'shops' => collect([$operator->shop])->filter(),
                'operators' => collect([$operator]),
                'selectedShopId' => $operator->shop_id,
                'selectedStatus' => 'all',
                'pendingCount' => $requests->where('status', 'pending')->count(),
            ]);
        }

        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman lembur.');
        }

        $shops = $user->role === 'admin'
            ? $this->getRoleScopedShops()
            : Shop::orderBy('nama')->get();

        $selectedShopId = $request->input('shop_id', 'all');
        if ($user->role === 'admin' && $shops->count() === 1) {
            $selectedShopId = $shops->first()->id;
        } elseif ($user->role === 'admin' && $selectedShopId !== 'all' && $selectedShopId !== '') {
            $this->ensureAdminOwnsShop((int) $selectedShopId);
        }
        $selectedStatus = $request->input('status', 'all');

        $query = OvertimeRequest::with(['shop', 'operator.user', 'requester', 'approver'])
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month);

        if ($selectedShopId !== 'all' && $selectedShopId !== '') {
            $query->where('shop_id', (int) $selectedShopId);
        } elseif ($user->role === 'admin' && $shops->isNotEmpty()) {
            $query->whereIn('shop_id', $shops->pluck('id')->all());
        }

        if (in_array($selectedStatus, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $selectedStatus);
        }

        $requests = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $operators = Operator::with(['user', 'shop'])
            ->when($user->role === 'admin' && $shops->isNotEmpty(), fn($q) => $q->whereIn('shop_id', $shops->pluck('id')->all()))
            ->orderBy('shop_id')
            ->get();

        $pendingCount = OvertimeRequest::where('status', 'pending')
            ->when($user->role === 'admin' && $shops->isNotEmpty(), fn($q) => $q->whereIn('shop_id', $shops->pluck('id')->all()))
            ->count();

        return view('overtime_requests.index', [
            'isOperator' => false,
            'operator' => null,
            'requests' => $requests,
            'selectedMonth' => $selectedMonth,
            'shops' => $shops,
            'operators' => $operators,
            'selectedShopId' => $selectedShopId,
            'selectedStatus' => $selectedStatus,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureTableExists();
        $user = Auth::user();

        if ($user->role === 'operator') {
            $operator = $user->operator;
            if (!$operator) {
                return redirect()->back()->with('error', 'Profil operator tidak ditemukan.');
            }

            $validated = $request->validate([
                'tanggal' => 'required|date',
                'jam_lembur' => 'required|numeric|min:0.5|max:16',
                'jenis' => 'required|in:biasa,hari_raya',
                'alasan' => 'required|string|max:500',
            ]);

            OvertimeRequest::create([
                'shop_id' => $operator->shop_id,
                'operator_id' => $operator->id,
                'tanggal' => $validated['tanggal'],
                'jam_lembur' => $validated['jam_lembur'],
                'jenis' => $validated['jenis'],
                'sumber' => 'pengajuan_operator',
                'status' => 'pending',
                'alasan' => $validated['alasan'],
                'requested_by' => $user->id,
            ]);

            return redirect()->back()->with('success', 'Pengajuan izin lembur berhasil dikirim dan menunggu persetujuan Super Admin.');
        }

        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Super Admin atau Admin Cabang yang dapat menugaskan lembur.');
        }

        $validated = $request->validate([
            'operator_id' => 'required|exists:operators,id',
            'tanggal' => 'required|date',
            'jam_lembur' => 'required|numeric|min:0.5|max:16',
            'jenis' => 'required|in:biasa,hari_raya',
            'alasan' => 'nullable|string|max:500',
        ]);

        $operator = Operator::findOrFail($validated['operator_id']);
        if ($user->role === 'admin' && !in_array((int) $operator->shop_id, $this->getAdminShopIds(), true)) {
            abort(403, 'Admin Cabang hanya dapat menugaskan lembur untuk operator di cabangnya sendiri.');
        }

        OvertimeRequest::create([
            'shop_id' => $operator->shop_id,
            'operator_id' => $operator->id,
            'tanggal' => $validated['tanggal'],
            'jam_lembur' => $validated['jam_lembur'],
            'jenis' => $validated['jenis'],
            'sumber' => 'penugasan_admin',
            'status' => 'approved',
            'alasan' => $validated['alasan'] ?: 'Penugasan lembur oleh ' . ($user->role === 'admin' ? 'Admin Cabang' : 'Super Admin'),
            'catatan_admin' => 'Ditugaskan langsung oleh ' . ($user->role === 'admin' ? 'Admin Cabang' : 'Super Admin'),
            'requested_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Penugasan lembur untuk operator berhasil disimpan dan otomatis disetujui.');
    }

    public function approve(Request $request, OvertimeRequest $overtimeRequest)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Super Admin atau Admin Cabang yang dapat menyetujui lembur.');
        }
        if ($user->role === 'admin' && !in_array((int) $overtimeRequest->shop_id, $this->getAdminShopIds(), true)) {
            abort(403, 'Admin Cabang hanya dapat menyetujui lembur di cabangnya sendiri.');
        }

        $validated = $request->validate([
            'jam_lembur'    => 'nullable|numeric|min:0.5|max:16',
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        $updatePayload = [
            'status'        => 'approved',
            'catatan_admin' => $validated['catatan_admin'] ?? 'Disetujui oleh ' . ($user->role === 'admin' ? 'Admin Cabang' : 'Super Admin'),
            'approved_by'   => $user->id,
            'approved_at'   => now(),
        ];
        if ($request->filled('jam_lembur')) {
            $updatePayload['jam_lembur'] = (float) $validated['jam_lembur'];
        }

        $overtimeRequest->update($updatePayload);

        \App\Models\AuditLog::log(
            action: 'OVERTIME_APPROVE',
            modelType: OvertimeRequest::class,
            modelId: $overtimeRequest->id,
            description: "Menyetujui lembur #{$overtimeRequest->id} ({$overtimeRequest->jam_lembur} jam) untuk operator #{$overtimeRequest->operator_id}.",
            shopId: (int) $overtimeRequest->shop_id
        );

        return redirect()->back()->with('success', 'Pengajuan lembur disetujui dan akan dihitung pada penggajian.');
    }

    public function reject(Request $request, OvertimeRequest $overtimeRequest)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Super Admin atau Admin Cabang yang dapat menolak lembur.');
        }
        if ($user->role === 'admin' && !in_array((int) $overtimeRequest->shop_id, $this->getAdminShopIds(), true)) {
            abort(403, 'Admin Cabang hanya dapat menolak lembur di cabangnya sendiri.');
        }

        $validated = $request->validate([
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        $overtimeRequest->update([
            'status' => 'rejected',
            'catatan_admin' => $validated['catatan_admin'] ?? 'Tidak disetujui oleh ' . ($user->role === 'admin' ? 'Admin Cabang' : 'Super Admin'),
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        \App\Models\AuditLog::log(
            action: 'OVERTIME_REJECT',
            modelType: OvertimeRequest::class,
            modelId: $overtimeRequest->id,
            description: "Menolak lembur #{$overtimeRequest->id} untuk operator #{$overtimeRequest->operator_id}.",
            shopId: (int) $overtimeRequest->shop_id
        );

        return redirect()->back()->with('success', 'Pengajuan lembur ditolak dan tidak dihitung ke gaji.');
    }

    public function destroy(OvertimeRequest $overtimeRequest)
    {
        $user = Auth::user();
        if ($user->role === 'operator') {
            $operator = $user->operator;
            if (!$operator || $overtimeRequest->operator_id !== $operator->id || $overtimeRequest->status !== 'pending') {
                abort(403, 'Hanya pengajuan lembur milik sendiri yang masih menunggu persetujuan yang dapat dibatalkan.');
            }
            $overtimeRequest->delete();
            return redirect()->back()->with('success', 'Pengajuan lembur berhasil dibatalkan.');
        }

        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Super Admin atau Admin Cabang yang dapat menghapus data lembur.');
        }
        if ($user->role === 'admin' && !in_array((int) $overtimeRequest->shop_id, $this->getAdminShopIds(), true)) {
            abort(403, 'Admin Cabang hanya dapat menghapus data lembur di cabangnya sendiri.');
        }

        $overtimeRequest->delete();
        return redirect()->back()->with('success', 'Data lembur berhasil dihapus.');
    }

    private function ensureTableExists(): void
    {
        if (Schema::hasTable('overtime_requests')) {
            return;
        }
        Schema::create('overtime_requests', function ($table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('operators')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('jam_lembur', 5, 2);
            $table->string('jenis', 30)->default('biasa');
            $table->string('sumber', 30)->default('pengajuan_operator');
            $table->string('status', 20)->default('pending');
            $table->text('alasan')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'tanggal', 'status']);
            $table->index(['operator_id', 'tanggal']);
        });
    }
}
