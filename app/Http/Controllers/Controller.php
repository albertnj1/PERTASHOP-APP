<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Tolak aksi tulis (create/update/delete) bila pengguna adalah investor (read-only).
     */
    protected function abortIfInvestor(string $message = 'Investor hanya memiliki akses lihat (read-only).'): void
    {
        if (Auth::user()?->role === 'investor') {
            abort(403, $message);
        }
    }

    /**
     * Ambil daftar ID cabang tempat investor berinvestasi.
     *
     * @return int[]
     */
    protected function getInvestorShopIds(): array
    {
        $investor = Auth::user()?->investor;
        if (!$investor) {
            return [];
        }

        return $investor->shops()->pluck('shops.id')->map(fn($id) => (int) $id)->toArray();
    }

    /**
     * Pastikan investor hanya mengakses cabang tempat dia berinvestasi.
     */
    protected function ensureInvestorOwnsShop(int $shopId, string $message = 'Anda tidak memiliki hak akses ke cabang ini.'): void
    {
        if (Auth::user()?->role === 'investor' && !in_array($shopId, $this->getInvestorShopIds(), true)) {
            abort(403, $message);
        }
    }

    /**
     * Ambil daftar ID cabang yang dikelola admin cabang saat ini.
     *
     * @return int[]
     */
    protected function getAdminShopIds(): array
    {
        $admin = Auth::user()?->admin;
        return $admin ? $admin->getShopIds() : [];
    }

    /**
     * Pastikan admin cabang hanya mengakses cabang yang ditugaskan kepadanya.
     */
    protected function ensureAdminOwnsShop(int $shopId, string $message = 'Anda tidak memiliki hak akses ke cabang ini.'): void
    {
        if (Auth::user()?->role === 'admin' && !in_array($shopId, $this->getAdminShopIds(), true)) {
            abort(403, $message);
        }
    }

    /**
     * Resolve shop_id untuk admin cabang (mendukung multi-pertashop).
     * Jika $requestedShopId diisi, validasi kepemilikannya; jika kosong, ambil cabang pertama.
     */
    protected function resolveAdminShopId(?int $requestedShopId = null): ?int
    {
        $shopIds = $this->getAdminShopIds();
        if (empty($shopIds)) {
            return null;
        }

        if ($requestedShopId !== null) {
            if (!in_array($requestedShopId, $shopIds, true)) {
                abort(403, 'Anda tidak memiliki hak akses ke cabang ini.');
            }
            return $requestedShopId;
        }

        return (int) $shopIds[0];
    }

    /**
     * Ambil daftar cabang sesuai cakupan role pengguna saat ini.
     */
    protected function getRoleScopedShops(): Collection
    {
        $user = Auth::user();
        if ($user?->role === 'admin') {
            $shopIds = $this->getAdminShopIds();
            return !empty($shopIds) ? Shop::whereIn('id', $shopIds)->orderBy('nama')->get() : collect();
        }
        if ($user?->role === 'investor') {
            return $user->investor ? $user->investor->shops()->get() : collect();
        }

        return Shop::all();
    }
}
