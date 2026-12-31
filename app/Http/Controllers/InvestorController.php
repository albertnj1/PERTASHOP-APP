<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Models\Investor;
use App\Support\CredentialPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class InvestorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            if (Auth::user()->role == 'admin') {
                $adminShopIds = $this->getAdminShopIds();
                $requestedShopId = $request->input('shop_id');
                if ($requestedShopId) {
                    $this->ensureAdminOwnsShop((int) $requestedShopId);
                    $targetShopIds = [(int) $requestedShopId];
                } else {
                    $targetShopIds = !empty($adminShopIds) ? $adminShopIds : [-1];
                }
                $investors = Investor::with(['user', 'shops'])
                    ->whereHas('shops', fn($q) => $q->whereIn('shops.id', $targetShopIds))
                    ->get()
                    ->sortByDesc(function ($investor) {
                        return $investor->shops->sum('pivot.nominal');
                    })
                    ->values();
            } else {
                $shop_id = $request->input('shop_id');
                if ($shop_id) {
                    $investors = Investor::with(['user', 'shops'])
                        ->whereRelation('shops', 'shops.id', $shop_id)
                        ->get()
                        ->sortByDesc(function ($investor) {
                            return $investor->shops->sum('pivot.nominal');
                        })
                        ->values();
                } else {
                    $investors = Investor::with(['user', 'shops'])
                        ->get()
                        ->sortByDesc(function ($investor) {
                            return $investor->shops->sum('pivot.nominal');
                        })
                        ->values();
                }
            }

            return DataTables::of($investors)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $button = '<a href="' . route('investors.show', $row->id) . '" class="btn btn-sm btn-info" title="View"><i class="fa fa-eye"></i> Detail</a>';
                    return $button;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            $shops = Shop::with('investors.user')
                ->whereIn('id', !empty($adminShopIds) ? $adminShopIds : [-1])
                ->get();
            $investorsList = Investor::with(['user', 'shops' => fn($q) => $q->whereIn('shops.id', !empty($adminShopIds) ? $adminShopIds : [-1])])
                ->whereHas('shops', fn($q) => $q->whereIn('shops.id', !empty($adminShopIds) ? $adminShopIds : [-1]))
                ->get()
                ->sortByDesc(function ($investor) {
                    return $investor->shops->sum('pivot.nominal');
                })
                ->values();
        } elseif (Auth::user()->role === 'investor') {
            $investorShopIds = $this->getInvestorShopIds();
            $shops = Shop::with('investors.user')
                ->whereIn('id', !empty($investorShopIds) ? $investorShopIds : [-1])
                ->get();
            $investorsList = Investor::with(['user', 'shops' => fn($q) => $q->whereIn('shops.id', !empty($investorShopIds) ? $investorShopIds : [-1])])
                ->whereHas('shops', fn($q) => $q->whereIn('shops.id', !empty($investorShopIds) ? $investorShopIds : [-1]))
                ->get()
                ->sortByDesc(function ($investor) {
                    return $investor->shops->sum('pivot.nominal');
                })
                ->values();
        } else {
            $shops = Shop::with('investors.user')->get();
            $investorsList = Investor::with(['user', 'shops'])
                ->get()
                ->sortByDesc(function ($investor) {
                    return $investor->shops->sum('pivot.nominal');
                })
                ->values();
        }

        $totalCapitalAll = $investorsList->sum(function ($inv) {
            return $inv->shops->sum('pivot.nominal');
        });

        $totalInvestorsCount = $investorsList->count();
        $totalShopsCount = $shops->count();

        return view('investor.index', compact('shops', 'investorsList', 'totalCapitalAll', 'totalInvestorsCount', 'totalShopsCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $shops = $this->getRoleScopedShops();
        return view('investor.create', compact('shops'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (Auth::user()->role === 'admin') {
            if (!in_array((int) $request->input('shop_id'), $this->getAdminShopIds(), true)) {
                abort(403, 'Admin Cabang hanya dapat menambah investor untuk Pertashop yang dikelolanya.');
            }
        }
        $rules = [
            'name'                  => 'required|string|max:255',
            'nama_lengkap_gelar'    => 'required|string|max:255',
            'nik'                   => 'nullable|string|max:255',
            'nomor_npwp'            => 'nullable|string|max:255',
            'alamat_domisili'       => 'required|string',
            'email_pribadi'         => 'nullable|email|max:255',
            'no_hp'                 => 'required|string|max:255',
            'nama_bank'             => 'required|string|max:255',
            'no_rekening'           => 'required|string|max:255',
            'atas_nama_rekening'    => 'required|string|max:255',
            'shop_id'               => 'required|exists:shops,id',
            'nominal'               => 'required|numeric|min:1',
        ];

        // Removed email pertashop rules

        $validated = $request->validate($rules);

        $shop = Shop::find($request->shop_id);

        // Kredensial awal mengikuti kebijakan baru: nama@pertashop[lokasi].com + sandi kuat acak
        $email    = CredentialPolicy::suggestEmail($request->name, $shop?->nama);
        $password = CredentialPolicy::generatePassword();

        DB::transaction(function () use ($request, $validated, $email, $password, $shop) {
            $user = User::create([
                'name'                => $validated['name'],
                'email'               => $email,
                'password'            => Hash::make($password),
                'encrypted_password'  => Crypt::encryptString($password),
                'password_changed_at' => now(),
                'role'                => 'investor',
            ]);

            $investorData = collect($validated)->except(['shop_id', 'nominal', 'name'])->all();
            $investorData['user_id'] = $user->id;
            $investorData['email_pertashop'] = $email;

            $investor = Investor::create($investorData);

            // Calculate persentase and attach to shop
            $persentase = 0;
            if ($shop && $shop->modal_awal > 0) {
                $persentase = ($request->nominal / $shop->modal_awal) * 100;
            }

            $investor->shops()->attach($request->shop_id, [
                'nominal' => $request->nominal,
                'persentase' => round($persentase, 2)
            ]);
        });

        return redirect()->route('investors.index')->with('success', "Investor berhasil ditambahkan. Email: {$email} | Sandi awal: {$password} (dapat disalin ulang di menu Edit > Pengaturan Akun)");
    }

    /**
     * Display the specified resource.
     */
    public function show(Investor $investor)
    {
        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            if (empty($adminShopIds) || !$investor->shops()->whereIn('shops.id', $adminShopIds)->exists()) {
                abort(403, 'Admin Cabang hanya dapat mengakses investor pada Pertashop yang dikelolanya.');
            }
            $investor->load(['user', 'shops' => fn($q) => $q->whereIn('shops.id', $adminShopIds)]);
        } else {
            $investor->load(['user', 'shops']);
        }

        $totalInvestasi = 0;
        foreach ($investor->shops as $shop) {
            $totalInvestasi += $shop->pivot->nominal ?? 0;
        }

        $shops = $this->getRoleScopedShops();

        return view('investor.show', compact('investor', 'totalInvestasi', 'shops'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Investor $investor)
    {
        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            if (empty($adminShopIds) || !$investor->shops()->whereIn('shops.id', $adminShopIds)->exists()) {
                abort(403, 'Admin Cabang hanya dapat mengelola investor pada Pertashop yang dikelolanya.');
            }
        }
        return view('investor.edit', compact('investor'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Investor $investor)
    {
        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            if (empty($adminShopIds) || !$investor->shops()->whereIn('shops.id', $adminShopIds)->exists()) {
                abort(403, 'Admin Cabang hanya dapat mengubah investor pada Pertashop yang dikelolanya.');
            }
        }
        $rules = [
            'name'                  => 'required|string|max:255',
            'nama_lengkap_gelar'    => 'required|string|max:255',
            'nik'                   => 'nullable|string|max:255',
            'nomor_npwp'            => 'nullable|string|max:255',
            'alamat_domisili'       => 'required|string',
            'email_pribadi'         => 'nullable|email|max:255',
            'no_hp'                 => 'required|string|max:255',
            'nama_bank'             => 'required|string|max:255',
            'no_rekening'           => 'required|string|max:255',
            'atas_nama_rekening'    => 'required|string|max:255',
        ];

        $isSuperAdmin = Auth::user()->role === 'super-admin';
        $investor->loadMissing('user');

        if ($isSuperAdmin) {
            $rules['email']    = CredentialPolicy::emailRules($investor->user, $request->input('email'));
            $rules['password'] = CredentialPolicy::passwordRules();
        }

        $validated = $request->validate($rules, CredentialPolicy::messages());

        $user = $investor->user;
        if (!$user) {
            return back()->withErrors(['email' => 'Akun user untuk investor ini tidak ditemukan!']);
        }

        $profile = collect($validated)->except(['email', 'password', 'name'])->all();

        $changes = DB::transaction(function () use ($investor, $user, $profile, $request, $isSuperAdmin) {
            $email    = $isSuperAdmin ? $request->input('email') : null;
            $password = $isSuperAdmin ? $request->input('password') : null;

            // 1. Tabel users (autentikasi)
            $changes = CredentialPolicy::applyToUser($user, $email, $password, $request->name);

            // 2. Tabel investors (profil) + cermin email login
            if (\Illuminate\Support\Facades\Schema::hasColumn('investors', 'email_pertashop')) {
                $profile['email_pertashop'] = $user->email;
            }
            if ($password && \Illuminate\Support\Facades\Schema::hasColumn('investors', 'sandi_email_pertashop')) {
                $profile['sandi_email_pertashop'] = null;
            }
            $investor->update($profile);

            return $changes;
        });

        $msg = 'Investor berhasil diupdate.';
        if ($changes) {
            $msg .= ' Kredensial login (' . implode(' & ', $changes) . ') diperbarui; sesi lama investor otomatis diputus.';
        }

        return redirect()->route('investors.index')->with('success', $msg);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Investor $investor)
    {
        if (Auth::user()->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            if (empty($adminShopIds) || !$investor->shops()->whereIn('shops.id', $adminShopIds)->exists()) {
                abort(403, 'Admin Cabang hanya dapat mengelola investor pada Pertashop yang dikelolanya.');
            }
        }
        $investor->delete();
        $investor->user?->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Data berhasil dihapus.',
            ]);
        }

        return redirect()->route('investors.index')->with('success', 'Data berhasil dihapus.');
    }

    public function updateCredentials(Request $request, Investor $investor)
    {
        if (Auth::user()->role !== 'super-admin') {
            abort(403, 'Unauthorized action.');
        }

        $investor->loadMissing('user');
        $user = $investor->user;
        if (!$user) {
            return back()->withErrors(['email' => 'Akun user untuk investor ini tidak ditemukan!']);
        }

        // Endpoint khusus kredensial: TIDAK memvalidasi data profil.
        $validated = $request->validate([
            'email'    => CredentialPolicy::emailRules($user, $request->input('email')),
            'password' => CredentialPolicy::passwordRules(),
        ], CredentialPolicy::messages());

        $changes = DB::transaction(function () use ($investor, $user, $validated) {
            $changes = CredentialPolicy::applyToUser($user, $validated['email'], $validated['password'] ?? null);

            $invUpdate = [];
            if (\Illuminate\Support\Facades\Schema::hasColumn('investors', 'email_pertashop')) {
                $invUpdate['email_pertashop'] = $user->email;
            }
            if (!empty($validated['password']) && \Illuminate\Support\Facades\Schema::hasColumn('investors', 'sandi_email_pertashop')) {
                $invUpdate['sandi_email_pertashop'] = null;
            }
            if (!empty($invUpdate)) {
                $investor->update($invUpdate);
            }

            return $changes;
        });

        $msg = $changes
            ? 'Kredensial login investor (' . implode(' & ', $changes) . ') berhasil diperbarui. Sesi lama investor otomatis diputus.'
            : 'Tidak ada perubahan kredensial.';

        return redirect()->route('investors.edit', $investor)->with('success', $msg)->with('open_tab', 'akun');
    }

    /**
     * Add investment to a shop for this investor
     */
    public function addInvestment(Request $request, Investor $investor)
    {
        $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'nominal' => 'required|numeric|min:1',
        ]);

        $shop = Shop::find($request->shop_id);
        $persentase = 0;
        if ($shop && $shop->modal_awal > 0) {
            $persentase = ($request->nominal / $shop->modal_awal) * 100;
        }

        // Check if already invested
        if ($investor->shops()->where('shop_id', $request->shop_id)->exists()) {
            return redirect()->back()->with('error', 'Investor sudah berinvestasi di Pertashop ini. Jika ingin mengubah, silakan edit data investasi.');
        }

        $investor->shops()->attach($request->shop_id, [
            'nominal' => $request->nominal,
            'persentase' => round($persentase, 2)
        ]);

        return redirect()->back()->with('success', 'Investasi baru berhasil ditambahkan.');
    }

    /**
     * Export laporan/ringkasan investasi ke PDF siap kirim.
     */
    public function exportPdf(Investor $investor)
    {
        $investor->load(['user', 'shops']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.investor_report', compact('investor'))
            ->setPaper('a4', 'portrait');

        $nameSlug = \Illuminate\Support\Str::slug($investor->name);
        return $pdf->download("Ringkasan_Investasi_{$nameSlug}.pdf");
    }

    public function toggleStatus(Request $request, Investor $investor)
    {
        $isActive = $request->input('is_active');
        $investor->is_active = $isActive !== null ? (bool)$isActive : !$investor->is_active;
        $investor->save();

        if ($investor->user) {
            $investor->user->is_active = $investor->is_active;
            $investor->user->save();
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'is_active' => (bool)$investor->is_active,
                'message' => 'Status investor berhasil diperbarui'
            ]);
        }

        return redirect()->back()->with('success', 'Status investor berhasil diubah');
    }
}
