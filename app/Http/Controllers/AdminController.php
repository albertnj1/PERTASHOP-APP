<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Shop;
use App\Models\User;
use App\Support\CredentialPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    private function ensureAdminShopsTable(): void
    {
        if (!Schema::hasTable('admin_shops')) {
            Schema::create('admin_shops', function ($table) {
                $table->id();
                $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
                $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['admin_id', 'shop_id']);
            });

            $admins = DB::table('admins')->whereNotNull('shop_id')->get(['id', 'shop_id']);
            $now = now();
            foreach ($admins as $adm) {
                DB::table('admin_shops')->updateOrInsert(
                    ['admin_id' => $adm->id, 'shop_id' => $adm->shop_id],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }

    private function authorizeSuperAdmin(): void
    {
        $role = Auth::user()?->role;
        if (!in_array($role, ['super-admin', 'super_admin', 'superadmin'], true)) {
            abort(403, 'Hanya Super Admin yang dapat mengelola akun Admin Cabang.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();
        $this->ensureAdminShopsTable();

        $shops = Shop::orderBy('nama')->get();
        $selectedShopId = $request->input('shop_id', 'all');

        $admins = Admin::with(['user', 'shop', 'shops'])
            ->when($selectedShopId !== 'all' && $selectedShopId !== '', function ($q) use ($selectedShopId) {
                $shopId = (int) $selectedShopId;
                $q->where(function ($sub) use ($shopId) {
                    $sub->whereHas('shops', fn($sq) => $sq->where('shops.id', $shopId))
                        ->orWhere('shop_id', $shopId);
                });
            })
            ->orderBy('id')
            ->get();

        return view('admin.index', compact('admins', 'shops', 'selectedShopId'));
    }

    public function create()
    {
        $this->authorizeSuperAdmin();
        $shops = Shop::orderBy('nama')->get();
        return view('admin.create', compact('shops'));
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();
        $this->ensureAdminShopsTable();

        if (!$request->filled('shop_ids') && $request->filled('shop_id')) {
            $request->merge(['shop_ids' => [(int) $request->input('shop_id')]]);
        }

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => CredentialPolicy::emailRules(null, $request->input('email')),
            'password'   => CredentialPolicy::passwordRules(required: true),
            'shop_ids'   => 'required|array|min:1',
            'shop_ids.*' => 'exists:shops,id',
            'no_hp'      => 'nullable|string|max:30',
            'alamat'     => 'nullable|string|max:500',
            'nama_bank'  => 'nullable|string|max:100',
            'no_rekening' => 'nullable|string|max:50',
            'atas_nama_rekening' => 'nullable|string|max:255',
        ], array_merge(CredentialPolicy::messages(), [
            'shop_ids.required' => 'Pilih minimal 1 Pertashop yang dikelola admin ini.',
            'shop_ids.min'      => 'Pilih minimal 1 Pertashop yang dikelola admin ini.',
        ]));

        $shopIds = array_values(array_unique(array_map('intval', $validated['shop_ids'])));

        DB::transaction(function () use ($validated, $shopIds) {
            $user = User::create([
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'password'  => Hash::make($validated['password']),
                'role'      => 'admin',
                'is_active' => true,
            ]);

            $admin = Admin::create([
                'user_id'            => $user->id,
                'shop_id'            => $shopIds[0],
                'no_hp'              => $validated['no_hp'] ?? null,
                'alamat'             => $validated['alamat'] ?? null,
                'nama_bank'          => $validated['nama_bank'] ?? null,
                'no_rekening'        => $validated['no_rekening'] ?? null,
                'atas_nama_rekening' => $validated['atas_nama_rekening'] ?? null,
            ]);

            $admin->shops()->sync($shopIds);
        });

        return redirect()->route('admins.index')->with('success', 'Akun Admin Cabang berhasil dibuat.');
    }

    public function edit(Admin $admin)
    {
        $this->authorizeSuperAdmin();
        $this->ensureAdminShopsTable();
        $admin->load(['user', 'shop', 'shops']);
        $shops = Shop::orderBy('nama')->get();
        $selectedShopIds = $admin->getShopIds();

        $lastLoginAt = null;
        if ($admin->user) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_at') && $admin->user->last_login_at) {
                $lastLoginAt = \Carbon\Carbon::parse($admin->user->last_login_at);
            } elseif (class_exists(\App\Models\AuditLog::class) && \Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
                $lastLoginLog = \App\Models\AuditLog::where('user_id', $admin->user->id)
                    ->where('action', 'LOGIN')
                    ->latest('id')
                    ->first();
                $lastLoginAt = $lastLoginLog?->created_at;
            }
        }

        return view('admin.edit', compact('admin', 'shops', 'selectedShopIds', 'lastLoginAt'));
    }

    public function update(Request $request, Admin $admin)
    {
        $this->authorizeSuperAdmin();
        $this->ensureAdminShopsTable();
        $admin->load('user');
        $user = $admin->user;

        if (!$request->filled('shop_ids') && $request->filled('shop_id')) {
            $request->merge(['shop_ids' => [(int) $request->input('shop_id')]]);
        }

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => CredentialPolicy::emailRules($user, $request->input('email')),
            'password'   => CredentialPolicy::passwordRules(required: false, confirmed: $request->filled('password')),
            'is_active'  => 'nullable|boolean',
            'shop_ids'   => 'required|array|min:1',
            'shop_ids.*' => 'exists:shops,id',
            'no_hp'      => 'nullable|string|max:30',
            'alamat'     => 'nullable|string|max:500',
            'nama_bank'  => 'nullable|string|max:100',
            'no_rekening' => 'nullable|string|max:50',
            'atas_nama_rekening' => 'nullable|string|max:255',
        ], array_merge(CredentialPolicy::messages(), [
            'shop_ids.required' => 'Pilih minimal 1 Pertashop yang dikelola admin ini.',
            'shop_ids.min'      => 'Pilih minimal 1 Pertashop yang dikelola admin ini.',
        ]));

        $shopIds = array_values(array_unique(array_map('intval', $validated['shop_ids'])));

        DB::transaction(function () use ($admin, $user, $validated, $shopIds, $request) {
            if ($user) {
                $userUpdates = [
                    'name'  => $validated['name'],
                    'email' => $validated['email'],
                ];
                if ($request->has('is_active')) {
                    $userUpdates['is_active'] = $request->boolean('is_active');
                }
                if (!empty($validated['password'])) {
                    $userUpdates['password'] = Hash::make($validated['password']);
                    $userUpdates['password_changed_at'] = now();
                }
                $user->update($userUpdates);
            }

            $admin->update([
                'shop_id'            => $shopIds[0],
                'no_hp'              => $validated['no_hp'] ?? null,
                'alamat'             => $validated['alamat'] ?? null,
                'nama_bank'          => $validated['nama_bank'] ?? null,
                'no_rekening'        => $validated['no_rekening'] ?? null,
                'atas_nama_rekening' => $validated['atas_nama_rekening'] ?? null,
            ]);

            $admin->shops()->sync($shopIds);
        });

        return redirect()->route('admins.index')->with('success', 'Data & akun Admin Cabang berhasil diperbarui.');
    }

    public function destroy(Admin $admin)
    {
        $this->authorizeSuperAdmin();
        DB::transaction(function () use ($admin) {
            $user = $admin->user;
            $admin->delete();
            if ($user) {
                $user->delete();
            }
        });

        return redirect()->route('admins.index')->with('success', 'Akun Admin Cabang berhasil dihapus.');
    }

    public function toggleStatus(Admin $admin)
    {
        $this->authorizeSuperAdmin();
        $user = $admin->user;
        if (!$user) {
            return response()->json(['message' => 'Akun user tidak ditemukan.'], 404);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return response()->json([
            'message'   => "Akun Admin Cabang berhasil {$statusLabel}.",
            'is_active' => (bool) $user->is_active,
        ]);
    }
}
