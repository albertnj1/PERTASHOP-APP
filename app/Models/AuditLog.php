<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    protected static bool $schemaChecked = false;
    protected static bool $paused = false;

    /**
     * Menjalankan callback tanpa menulis baris log ke audit_logs (berguna saat bulk backdate import).
     */
    public static function withoutAuditing(callable $callback): mixed
    {
        $previous = static::$paused;
        static::$paused = true;

        try {
            return $callback();
        } finally {
            static::$paused = $previous;
        }
    }

    public static function isPaused(): bool
    {
        return static::$paused;
    }

    /**
     * Memastikan kolom shop_id tersedia pada tabel audit_logs secara otomatis.
     */
    public static function ensureSchema(): void
    {
        if (static::$schemaChecked) {
            return;
        }

        try {
            if (! Schema::hasTable('audit_logs')) {
                return;
            }

            if (! Schema::hasColumn('audit_logs', 'shop_id')) {
                Schema::table('audit_logs', function ($table) {
                    $table->unsignedBigInteger('shop_id')->nullable()->after('user_id');
                    $table->index('shop_id', 'audit_logs_shop_id_index');
                    $table->index('created_at', 'audit_logs_created_at_index');
                    $table->index(['shop_id', 'created_at'], 'audit_logs_shop_created_index');
                });
            }

            static::$schemaChecked = true;
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum siap saat migrasi awal
        }
    }

    /**
     * Mencatat aktivitas ke database secara aman tanpa mengganggu transaksi utama.
     */
    public static function log(
        string $action,
        string $modelType,
        ?int $modelId = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $shopId = null,
        ?int $userId = null
    ): ?static {
        if (static::$paused) {
            return null;
        }

        try {
            if (! Schema::hasTable('audit_logs')) {
                return null;
            }

            static::ensureSchema();

            $actor = Auth::user();
            $resolvedUserId = $userId ?? $actor?->id;
            $resolvedShopId = $shopId ?? static::resolveUserShopId($actor);

            $payload = [
                'user_id'     => $resolvedUserId,
                'action'      => $action,
                'model_type'  => $modelType,
                'model_id'    => $modelId,
                'description' => $description,
                'old_values'  => $oldValues,
                'new_values'  => $newValues,
                'ip_address'  => request() ? request()->ip() : null,
            ];

            if (Schema::hasColumn('audit_logs', 'shop_id')) {
                $payload['shop_id'] = $resolvedShopId;
            }

            return static::create($payload);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function resolveUserShopId(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        if ($user->role === 'admin') {
            $admin = Admin::where('user_id', $user->id)->first();
            $shopIds = $admin ? $admin->getShopIds() : [];
            return !empty($shopIds) ? (int) $shopIds[0] : null;
        }

        if ($user->role === 'operator') {
            $shopId = Operator::where('user_id', $user->id)->value('shop_id');
            return $shopId ? (int) $shopId : null;
        }

        return null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public static function moduleLabels(): array
    {
        return [
            User::class               => 'Autentikasi & Akun',
            DailyReport::class        => 'Laporan Harian',
            DailyReportDeposit::class => 'Setoran Laporan',
            Incoming::class           => 'Pembelian BBM',
            Spending::class           => 'Pengeluaran',
            Price::class              => 'Perubahan Harga',
            ShiftSchedule::class      => 'Jadwal Shift & Presensi',
            ShiftSwap::class          => 'Tukar Shift',
            EmployeeLoan::class       => 'Kasbon Operator',
            PayrollPeriod::class      => 'Periode Penggajian',
            PayrollDetail::class      => 'Rincian Gaji',
            PayrollSystem::class      => 'Skema Penggajian',
            Operator::class           => 'Data Operator',
            Shop::class               => 'Data Pertashop',
            SoOrder::class            => 'Order SO',
            TestPump::class           => 'Test Pump',
            BackdateExcelFile::class  => 'Arsip Excel Backdate',
        ];
    }

    public static function actionLabels(): array
    {
        return [
            'LOGIN'                    => 'Login',
            'LOGOUT'                   => 'Logout',
            'CREATE'                   => 'Tambah Data',
            'UPDATE'                   => 'Ubah Data',
            'DELETE'                   => 'Hapus Data',
            'UPDATE_OPERATOR_INPUT'    => 'Ubah Input Operator',
            'UPDATE_DEPOSIT'           => 'Ubah Setoran',
            'UPDATE_INCOMING_PURCHASE' => 'Ubah Pembelian',
            'UPDATE_SPENDING'          => 'Ubah Pengeluaran',
        ];
    }

    public function getModuleLabelAttribute(): string
    {
        $map = static::moduleLabels();
        return $map[$this->model_type] ?? class_basename((string) $this->model_type);
    }

    public function getActionLabelAttribute(): string
    {
        $key = strtoupper((string) $this->action);
        $map = static::actionLabels();
        return $map[$key] ?? ucwords(strtolower(str_replace('_', ' ', $key)));
    }
}
