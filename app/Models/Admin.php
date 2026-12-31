<?php

namespace App\Models;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Schema;

class Admin extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function shops()
    {
        return $this->belongsToMany(Shop::class, 'admin_shops')->withTimestamps();
    }

    /**
     * Ambil seluruh ID Pertashop yang ditugaskan ke admin ini.
     *
     * @return int[]
     */
    public function getShopIds(): array
    {
        if (Schema::hasTable('admin_shops')) {
            $ids = $this->shops()->pluck('shops.id')->map(fn($id) => (int) $id)->all();
            if (!empty($ids)) {
                return $ids;
            }
        }

        return $this->shop_id ? [(int) $this->shop_id] : [];
    }

    public function hasShop(int $shopId): bool
    {
        return in_array($shopId, $this->getShopIds(), true);
    }
}
