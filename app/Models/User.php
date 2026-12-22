<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Admin;
use App\Models\Investor;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'shop_id',
        'encrypted_password',
        'password_changed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'encrypted_password',
        'password_changed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at'   => 'datetime',
        'password_changed_at' => 'datetime',
        'is_active'           => 'boolean',
        // PERHATIAN: Jangan tambahkan 'password' => 'hashed' di sini!
        // Semua controller sudah memanggil Hash::make() secara eksplisit.
        // Cast 'hashed' akan menyebabkan double-hashing dan password tidak bisa diverifikasi.
    ];

    protected $appends = ['short_name'];

    // ── Mutator: Normalisasi email saat disimpan ──

    /**
     * Selalu simpan email dalam bentuk lowercase dan trimmed.
     */
    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower(trim($value));
    }

    // ── Relationships ──

    public function operator()
    {
        return $this->hasOne(Operator::class);
    }

    public function admin()
    {
        return $this->hasOne(Admin::class);
    }

    public function investor()
    {
        return $this->hasOne(Investor::class);
    }

    // ── Accessors ──

    public function getNameAttribute($value): string
    {
        $role = $this->attributes['role'] ?? null;
        if (in_array($role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)
            && strtoupper(trim((string) $value)) === 'PT SAM') {
            return 'Administrator';
        }
        return (string) ($value ?? '');
    }

    #accessor to get short name
    public function getShortNameAttribute()
    {
        return explode(' ', $this->name)[0];
    }
}

