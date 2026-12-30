<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\BackdateExcelFile;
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
use App\Observers\ActivityAuditObserver;
use App\Services\Validation\BusinessValidator;
use App\Services\Validation\CarryForwardValidator;
use App\Services\Validation\DataQualityEngine;
use App\Services\Validation\FormulaValidator;
use App\Services\Validation\InputValidator;
use App\Services\Validation\PriceValidator;
use App\Services\Validation\ValidationPipeline;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('Helpers/NumberHelper.php'))) {
            require_once app_path('Helpers/NumberHelper.php');
        }

        // Bind CarryForwardValidator dengan toleransi dari config
        $this->app->bind(CarryForwardValidator::class, function () {
            return new CarryForwardValidator(
                toliTolerance: (float) config('validation.carry_forward.totalisator_tolerance', 1.0),
                stokTolerance: (float) config('validation.carry_forward.stok_tolerance', 50.0)
            );
        });

        // Bind PriceValidator dengan toleransi dari config
        $this->app->bind(PriceValidator::class, function () {
            return new PriceValidator(
                priceTolerance: (float) config('validation.price.tolerance', 100.0)
            );
        });

        // ValidationPipeline: modular array of ValidatorInterface
        $this->app->bind(ValidationPipeline::class, function ($app) {
            return new ValidationPipeline(
                validators: [
                    $app->make(InputValidator::class),
                    $app->make(CarryForwardValidator::class),
                    $app->make(BusinessValidator::class),
                    $app->make(PriceValidator::class),
                    $app->make(FormulaValidator::class),
                ],
                dataQualityEngine: $app->make(DataQualityEngine::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production' || env('FORCE_HTTPS', false)) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \App\Models\DailyReport::observe(\App\Observers\DailyReportObserver::class);

        $auditedModels = [
            User::class,
            DailyReport::class,
            DailyReportDeposit::class,
            Incoming::class,
            Spending::class,
            Price::class,
            ShiftSchedule::class,
            ShiftSwap::class,
            EmployeeLoan::class,
            PayrollPeriod::class,
            PayrollDetail::class,
            PayrollSystem::class,
            Operator::class,
            Shop::class,
            SoOrder::class,
            TestPump::class,
            BackdateExcelFile::class,
        ];

        foreach ($auditedModels as $modelClass) {
            $modelClass::observe(ActivityAuditObserver::class);
        }

        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                AuditLog::log(
                    action: 'LOGIN',
                    modelType: User::class,
                    modelId: $event->user->id,
                    description: 'Login ke sistem (' . ($event->user->name ?? $event->user->email) . ')',
                    shopId: AuditLog::resolveUserShopId($event->user),
                    userId: $event->user->id
                );
            }
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user instanceof User) {
                AuditLog::log(
                    action: 'LOGOUT',
                    modelType: User::class,
                    modelId: $event->user->id,
                    description: 'Logout dari sistem (' . ($event->user->name ?? $event->user->email) . ')',
                    shopId: AuditLog::resolveUserShopId($event->user),
                    userId: $event->user->id
                );
            }
        });

        // RBAC Gate: Super Admin ALL-ACCESS (Melihat & Mengelola Semua Modul Tanpa Pembatasan)
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            if (in_array($user->role, ['super-admin', 'super_admin', 'admin'])) {
                return true;
            }
        });
    }
}

