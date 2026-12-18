<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\DailyReport;
use App\Models\DailyReportDeposit;
use App\Models\EmployeeLoan;
use App\Models\Incoming;
use App\Models\Operator;
use App\Models\PayrollDetail;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\ShiftSwap;
use App\Models\Shop;
use App\Models\SoOrder;
use App\Models\Spending;
use App\Models\TestPump;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class ActivityAuditObserver
{
    /**
     * Model yang sudah memiliki hook AuditLog::log khusus saat event tertentu.
     */
    private const SKIP_UPDATED_MODELS = [
        DailyReport::class,
        DailyReportDeposit::class,
        Incoming::class,
        Spending::class,
    ];

    private const SKIP_DELETED_MODELS = [
        DailyReport::class,
    ];

    private const EXCLUDED_FIELDS = [
        'password',
        'remember_token',
        'created_at',
        'updated_at',
    ];

    public function created(Model $model): void
    {
        $this->record('CREATE', $model, null, $this->sanitizeAttributes($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        if (in_array($model::class, self::SKIP_UPDATED_MODELS, true)) {
            return;
        }

        $dirty = Arr::except($model->getDirty(), self::EXCLUDED_FIELDS);
        if (empty($dirty)) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($dirty) as $field) {
            $oldValues[$field] = $model->getOriginal($field);
        }

        $this->record('UPDATE', $model, $oldValues, $dirty);
    }

    public function deleted(Model $model): void
    {
        if (in_array($model::class, self::SKIP_DELETED_MODELS, true)) {
            return;
        }

        $this->record('DELETE', $model, $this->sanitizeAttributes($model->getOriginal()), null);
    }

    private function record(string $action, Model $model, ?array $oldValues, ?array $newValues): void
    {
        if (AuditLog::isPaused()) {
            return;
        }

        try {
            $moduleName = $this->resolveModuleName($model);
            $verb = match ($action) {
                'CREATE' => 'Menambahkan',
                'UPDATE' => 'Mengubah',
                'DELETE' => 'Menghapus',
                default  => $action,
            };

            $descriptor = $this->resolveDescriptor($model);
            $description = trim("{$verb} {$moduleName} {$descriptor}");

            AuditLog::log(
                action: $action,
                modelType: $model::class,
                modelId: $model->getKey() ? (int) $model->getKey() : null,
                description: $description,
                oldValues: $oldValues ?: null,
                newValues: $newValues ?: null,
                shopId: $this->resolveShopId($model)
            );
        } catch (\Throwable $e) {
            // Pencatatan log tidak boleh menggagalkan operasi utama
        }
    }

    private function sanitizeAttributes(array $attributes): array
    {
        return Arr::except($attributes, self::EXCLUDED_FIELDS);
    }

    private function resolveModuleName(Model $model): string
    {
        $map = AuditLog::moduleLabels();

        return $map[$model::class] ?? class_basename($model);
    }

    private function resolveDescriptor(Model $model): string
    {
        $label = $model->getAttribute('nama')
            ?? $model->getAttribute('name')
            ?? $model->getAttribute('nama_sistem')
            ?? $model->getAttribute('original_filename')
            ?? $model->getAttribute('no_so')
            ?? $model->getAttribute('tanggal')
            ?? $model->getAttribute('date');

        $id = $model->getKey() ? '#' . $model->getKey() : '';

        if ($label !== null && $label !== '') {
            return trim("{$id} ({$label})");
        }

        return $id;
    }

    private function resolveShopId(Model $model): ?int
    {
        if ($model instanceof Shop) {
            return $model->getKey() ? (int) $model->getKey() : null;
        }

        $directShopId = $model->getAttribute('shop_id');
        if (! empty($directShopId)) {
            return (int) $directShopId;
        }

        if ($model instanceof DailyReportDeposit) {
            return $model->dailyReport?->shop_id ? (int) $model->dailyReport->shop_id : null;
        }

        if ($model instanceof ShiftSwap) {
            $shopId = $model->shiftSchedule?->shop_id ?? $model->operatorAsal?->shop_id;
            return $shopId ? (int) $shopId : null;
        }

        if ($model instanceof EmployeeLoan) {
            return $model->operator?->shop_id ? (int) $model->operator->shop_id : null;
        }

        if ($model instanceof PayrollDetail) {
            $shopId = $model->period?->shop_id ?? $model->operator?->shop_id;
            return $shopId ? (int) $shopId : null;
        }

        if ($model instanceof User) {
            return AuditLog::resolveUserShopId($model);
        }

        if ($model instanceof Operator || $model instanceof PayrollPeriod || $model instanceof PayrollSystem || $model instanceof Price || $model instanceof ShiftSchedule) {
            $shopId = $model->getAttribute('shop_id');
            return $shopId ? (int) $shopId : null;
        }

        return null;
    }
}
