<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Models\Operator;
use App\Support\CredentialPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class OperatorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user  = Auth::user();
        $shops = $this->getRoleScopedShops();

        if ($user->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            $operatorsQuery = !empty($adminShopIds)
                ? Operator::with(['user', 'shop'])->whereIn('shop_id', $adminShopIds)->latest()
                : Operator::whereRaw('1 = 0');
            if ($request->ajax() && $request->filled('shop_id')) {
                $this->ensureAdminOwnsShop((int) $request->input('shop_id'));
                $operatorsQuery->where('shop_id', (int) $request->input('shop_id'));
            }
            $operators = $operatorsQuery->get();
        } elseif ($user->role === 'investor') {
            $investorShopIds = $shops->pluck('id');
            $operators       = $investorShopIds->isNotEmpty()
                ? Operator::with(['user', 'shop'])->whereIn('shop_id', $investorShopIds)->latest()->get()
                : collect();
        } else {
            $operatorsQuery = Operator::with(['user', 'shop'])->latest();
            if ($request->ajax() && $request->filled('shop_id')) {
                $operatorsQuery->where('shop_id', $request->input('shop_id'));
            }
            $operators = $operatorsQuery->get();
        }

        if ($request->ajax()) {
            return DataTables::of($operators)
                ->addIndexColumn()
                ->addColumn('status', function ($row) {
                    if ($row->user && $row->user->is_active) {
                        return '<span class="badge badge-success px-2 py-1" style="border-radius: 6px;"><i class="fas fa-check-circle mr-1"></i> AKTIF</span>';
                    } else {
                        return '<span class="badge badge-secondary px-2 py-1" style="border-radius: 6px;"><i class="fas fa-lock mr-1"></i> NON-AKTIF</span>';
                    }
                })
                ->addColumn('action', function ($row) use ($user) {
                    $button = '<div class="btn-group" role="group">';
                    $button .= '<a href="' . route('operators.show', $row->id) . '" class="btn btn-sm btn-outline-info" title="Preview Profile"><i class="fas fa-eye"></i></a>';

                    if ($user->role === 'investor') {
                        $button .= '</div>';
                        return $button;
                    }
                    
                    $isActive = $row->user ? $row->user->is_active : true;
                    
                    $button .= '<a href="' . route('operators.edit', $row->id) . '" class="btn btn-sm btn-outline-primary ml-1" title="Edit Data Operator"><i class="fas fa-edit"></i></a>';
                    
                    if ($isActive) {
                        $button .= '<button class="btn btn-sm btn-outline-warning ml-1 btn-toggle-status" title="Nonaktifkan Akses" data-id="' . $row->id . '"><i class="fas fa-lock"></i></button>';
                    } else {
                        $button .= '<button class="btn btn-sm btn-outline-success ml-1 btn-toggle-status" title="Aktifkan Akses" data-id="' . $row->id . '"><i class="fas fa-unlock"></i></button>';
                    }

                    $button .= '<button class="btn btn-sm btn-outline-danger ml-1 btn-delete" title="Hapus Operator" data-id="' . $row->id . '"><i class="fas fa-trash-alt"></i></button>';
                    $button .= '</div>';

                    return $button;
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        $totalOperatorsCount  = $operators->count();
        $activeOperatorsCount = $operators->filter(fn($o) => $o->user?->is_active ?? true)->count();
        $shopsCoveredCount    = $operators->pluck('shop_id')->unique()->filter()->count();

        return view('operator.index', compact('operators', 'shops', 'totalOperatorsCount', 'activeOperatorsCount', 'shopsCoveredCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');
        $shops = $this->getRoleScopedShops();

        return view('operator.create', compact('shops'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');
        if (Auth::user()->role === 'admin') {
            if (!in_array((int) $request->input('shop_id'), $this->getAdminShopIds(), true)) {
                abort(403, 'Admin Cabang hanya dapat menambah operator untuk Pertashop yang dikelolanya.');
            }
        }
        $rules = [
            'shop_id' => 'required',
            'name' => 'required',
            'alamat' => 'required',
            'no_hp' => 'required',
            'no_rekening' => 'required',
            'nama_bank' => 'required',
            'atas_nama_rekening' => 'required',
            'nik' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required|date',
            'jenis_kelamin' => 'required',
            'agama' => 'required',
            'status_perkawinan' => 'required',
            'pekerjaan' => 'required',
            'kewarganegaraan' => 'required',
            'no_kk' => 'required',
            'nama_ayah' => 'required',
            'nama_ibu' => 'required',
            'status_hubungan' => 'required',
            'email_pribadi' => 'nullable|email',
            'akun_medsos' => 'nullable',
            'pendidikan_terakhir' => 'required',
            'asal_sekolah' => 'nullable',
            'golongan_darah' => 'required',
            'nomor_paspor' => 'nullable',
            'nomor_sim' => 'nullable',
            'jenis_sim' => 'nullable',
            'nomor_bpjs' => 'nullable',
            'nomor_npwp' => 'required',
            'pas_foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        // Removed email pertashop rules

        $validated = $request->validate($rules);
        
        if ($request->hasFile('pas_foto')) {
            $validated['pas_foto'] = $request->file('pas_foto')->store('pas_foto', 'public');
        }

        $shop = Shop::find($request->shop_id);

        // Kredensial awal mengikuti kebijakan baru: nama@pertashop[lokasi].com + sandi kuat acak
        $email    = CredentialPolicy::suggestEmail($request->name, $shop?->nama);
        $password = CredentialPolicy::generatePassword();

        DB::transaction(function () use ($request, $email, $password, &$validated) {
            $user = User::create([
                'name' => $request->name,
                'email' => $email,
                'password' => Hash::make($password),
                'encrypted_password' => Crypt::encryptString($password),
                'password_changed_at' => now(),
                'role' => 'operator',
            ]);

            $operatorData = collect($validated)->except(['name'])->all();
            $operatorData['user_id'] = $user->id;
            $operatorData['email_pertashop'] = $email;
            $operatorData['sandi_email_pertashop'] = null;

            Operator::create($operatorData);
        });

        return redirect()->route('operators.index')->with('success', "Operator berhasil ditambahkan. Email: {$email} | Sandi awal: {$password} (dapat disalin ulang di menu Edit > Pengaturan Akun)");
    }

    /**
     * Display the specified resource.
     */
    public function show(Operator $operator)
    {
        $this->ensureInvestorOwnsShop((int) $operator->shop_id, 'Anda tidak memiliki hak akses untuk melihat operator cabang ini.');
        if (Auth::user()->role === 'admin' && !in_array((int) $operator->shop_id, $this->getAdminShopIds(), true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat operator cabang ini.');
        }

        return view('operator.show', compact('operator'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Operator $operator)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');
        if (Auth::user()->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $operator->shop_id, 'Anda tidak memiliki hak akses untuk mengubah operator cabang lain.');
        }

        $shops = $this->getRoleScopedShops();

        return view('operator.edit', compact('operator', 'shops'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Operator $operator)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');
        if (Auth::user()->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $operator->shop_id, 'Anda tidak memiliki hak akses untuk mengubah operator cabang lain.');
            $this->ensureAdminOwnsShop((int) $request->input('shop_id'), 'Admin Cabang hanya dapat menugaskan operator ke Pertashop yang dikelolanya.');
        }

        $isSuperAdmin = Auth::user()->role === 'super-admin';

        $rules = [
            'shop_id' => 'required',
            'name' => 'required',
            'alamat' => 'required',
            'no_hp' => 'required',
            'no_rekening' => 'required',
            'nama_bank' => 'required',
            'atas_nama_rekening' => 'required',
            'nik' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required|date',
            'jenis_kelamin' => 'required',
            'agama' => 'required',
            'status_perkawinan' => 'required',
            'pekerjaan' => 'required',
            'kewarganegaraan' => 'required',
            'no_kk' => 'required',
            'nama_ayah' => 'required',
            'nama_ibu' => 'required',
            'status_hubungan' => 'required',
            'email_pribadi' => 'nullable|email',
            'akun_medsos' => 'nullable',
            'pendidikan_terakhir' => 'required',
            'asal_sekolah' => 'nullable',
            'golongan_darah' => 'required',
            'nomor_paspor' => 'nullable',
            'nomor_sim' => 'nullable',
            'jenis_sim' => 'nullable',
            'nomor_bpjs' => 'nullable',
            'nomor_npwp' => 'required',
            'pas_foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        // Kredensial hanya boleh diubah Super Admin
        if ($isSuperAdmin) {
            $rules['email']    = CredentialPolicy::emailRules($operator->user, $request->input('email'));
            $rules['password'] = CredentialPolicy::passwordRules();
        }

        $validated = $request->validate($rules, CredentialPolicy::messages());

        unset($validated['email'], $validated['password'], $validated['name']);

        if ($request->hasFile('pas_foto')) {
            if ($operator->pas_foto) {
                Storage::disk('public')->delete($operator->pas_foto);
            }
            $validated['pas_foto'] = $request->file('pas_foto')->store('pas_foto', 'public');
        }

        $user = $operator->user;
        if (!$user) {
            return back()->withErrors(['email' => 'Akun user untuk operator ini tidak ditemukan!']);
        }

        $changes = DB::transaction(function () use ($operator, $user, $validated, $request, $isSuperAdmin) {
            $email    = $isSuperAdmin ? $request->input('email') : null;
            $password = $isSuperAdmin ? $request->input('password') : null;

            // 1. Tabel users (autentikasi)
            $changes = CredentialPolicy::applyToUser($user, $email, $password, $request->name);

            // 2. Tabel operators (profil) + cermin email login
            if (\Illuminate\Support\Facades\Schema::hasColumn('operators', 'email_pertashop')) {
                $validated['email_pertashop'] = $user->email;
            }
            if ($password && \Illuminate\Support\Facades\Schema::hasColumn('operators', 'sandi_email_pertashop')) {
                $validated['sandi_email_pertashop'] = null;
            }
            $operator->update($validated);

            return $changes;
        });

        $msg = 'Data operator berhasil diupdate.';
        if ($changes) {
            $msg .= ' Kredensial login (' . implode(' & ', $changes) . ') diperbarui; sesi lama operator otomatis diputus.';
        }

        return redirect()->route('operators.index')->with('success', $msg);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Operator $operator)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');

        $operator->delete();
        $operator->user?->delete();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Data berhasil dihapus.',
            ]);
        }

        return redirect()->route('operators.index')->with('success', 'Data berhasil dihapus.');
    }

    public function updateCredentials(Request $request, Operator $operator)
    {
        if (Auth::user()->role !== 'super-admin') {
            abort(403, 'Unauthorized action.');
        }

        $operator->loadMissing('user');
        $user = $operator->user;

        // Endpoint khusus kredensial: TIDAK memvalidasi data profil,
        // sehingga tetap bisa dipakai walau data profil operator belum lengkap.
        $validated = $request->validate([
            'email'    => CredentialPolicy::emailRules($user, $request->input('email')),
            'password' => CredentialPolicy::passwordRules(!$user),
        ], CredentialPolicy::messages());

        $changes = DB::transaction(function () use ($operator, &$user, $validated) {
            if (!$user) {
                $user = User::create([
                    'name'                => $operator->name ?? 'Operator',
                    'email'               => strtolower(trim($validated['email'])),
                    'password'            => Hash::make($validated['password']),
                    'encrypted_password'  => Crypt::encryptString($validated['password']),
                    'password_changed_at' => now(),
                    'role'                => 'operator',
                ]);
                $operator->update(['user_id' => $user->id, 'email_pertashop' => $user->email]);
                return ['akun dibuat'];
            }

            $changes = CredentialPolicy::applyToUser($user, $validated['email'], $validated['password'] ?? null);

            $opUpdate = [];
            if (\Illuminate\Support\Facades\Schema::hasColumn('operators', 'email_pertashop')) {
                $opUpdate['email_pertashop'] = $user->email;
            }
            if (!empty($validated['password']) && \Illuminate\Support\Facades\Schema::hasColumn('operators', 'sandi_email_pertashop')) {
                $opUpdate['sandi_email_pertashop'] = null;
            }
            if (!empty($opUpdate)) {
                $operator->update($opUpdate);
            }

            return $changes;
        });

        $msg = $changes
            ? 'Kredensial login operator (' . implode(' & ', $changes) . ') berhasil diperbarui. Sesi lama operator otomatis diputus.'
            : 'Tidak ada perubahan kredensial.';

        return redirect()->route('operators.edit', $operator)->with('success', $msg)->with('open_tab', 'akun');
    }

    public function toggleStatus(Operator $operator)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');

        $user = $operator->user;
        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return response()->json([
            'message' => "Akun operator berhasil $status.",
            'is_active' => $user->is_active
        ]);
    }

    public function deletePasFoto(Operator $operator)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses baca pada data operator.');

        if ($operator->pas_foto) {
            Storage::disk('public')->delete($operator->pas_foto);
            $operator->update(['pas_foto' => null]);
        }

        return redirect()->route('operators.edit', $operator)->with('success', 'Pas foto operator berhasil dihapus.');
    }
}
