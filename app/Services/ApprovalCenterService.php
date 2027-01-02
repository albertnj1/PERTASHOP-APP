<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\EmployeeLoan;
use App\Models\Operator;
use App\Models\OvertimeRequest;
use App\Models\ShiftSwap;
use App\Models\Shop;
use App\Models\ShortfallSettlement;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class ApprovalCenterService
{
    /**
     * Ambil ringkasan antrean approval pending untuk Superadmin (semua cabang) atau Admin Cabang (cabang kelolaannya).
     * Investor & Operator tidak melihat antrean approval cabang.
     */
    public function getPendingSummaryForUser(?User $user, ?int $filterShopId = null): array
    {
        if (!$user) {
            return $this->emptySummary();
        }

        $isSuperAdmin = in_array($user->role, ['super-admin', 'super_admin', 'superadmin'], true);
        $isAdmin = $user->role === 'admin';

        if (!$isSuperAdmin && !$isAdmin) {
            return $this->emptySummary();
        }

        if ($isAdmin) {
            $adminShopIds = $user->admin ? $user->admin->getShopIds() : [];
            if (empty($adminShopIds)) {
                return $this->emptySummary();
            }
            if ($filterShopId !== null && $filterShopId > 0) {
                if (!in_array($filterShopId, $adminShopIds, true)) {
                    return $this->emptySummary();
                }
                $shopIds = [$filterShopId];
            } else {
                $shopIds = $adminShopIds;
            }
        } else {
            if ($filterShopId !== null && $filterShopId > 0) {
                $shopIds = [$filterShopId];
            } else {
                $shopIds = Shop::pluck('id')->map(fn ($id) => (int) $id)->all();
            }
        }

        if (empty($shopIds)) {
            return $this->emptySummary();
        }

        // 1. Kasbon Pending (employee_loans)
        $loansCount = 0;
        if (Schema::hasTable('employee_loans')) {
            $loansCount = EmployeeLoan::where('status', 'pending')
                ->whereHas('operator', fn ($q) => $q->whereIn('shop_id', $shopIds))
                ->count();
        }

        // 2. Izin Lembur Pending (overtime_requests)
        $overtimeCount = 0;
        if (Schema::hasTable('overtime_requests')) {
            $overtimeCount = OvertimeRequest::where('status', 'pending')
                ->whereIn('shop_id', $shopIds)
                ->count();
        }

        // 3. Tukar Shift Pending (shift_swaps)
        $swapCount = 0;
        if (Schema::hasTable('shift_swaps')) {
            $swapCount = ShiftSwap::where('status', 'pending')
                ->whereHas('shiftSchedule', fn ($q) => $q->whereIn('shop_id', $shopIds))
                ->count();
        }

        // 4. Request Edit Stik Hujan (daily_reports)
        $rainEditCount = 0;
        if (Schema::hasTable('daily_reports') && Schema::hasColumn('daily_reports', 'is_rain_pending_stik') && Schema::hasColumn('daily_reports', 'rain_edit_requested_at')) {
            $rainEditCount = DailyReport::whereIn('shop_id', $shopIds)
                ->where('is_rain_pending_stik', true)
                ->whereNotNull('rain_edit_requested_at')
                ->count();
        }

        // 5. Shortfall Settlement Menunggu Keputusan (shortfall_settlements)
        $shortfallCount = 0;
        if (Schema::hasTable('shortfall_settlements')) {
            $shortfallCount = ShortfallSettlement::whereIn('shop_id', $shopIds)
                ->where('metode', ShortfallSettlement::METODE_MENUNGGU)
                ->count();
        }

        $categories = [
            [
                'key' => 'employee_loans',
                'label' => 'Kasbon Karyawan',
                'count' => $loansCount,
                'icon' => 'fa-hand-holding-usd',
                'color' => '#2563eb',
                'bg' => '#eff6ff',
                'url' => route('employee-loans.index'),
            ],
            [
                'key' => 'overtime_requests',
                'label' => 'Izin Lembur',
                'count' => $overtimeCount,
                'icon' => 'fa-user-clock',
                'color' => '#d97706',
                'bg' => '#fffbeb',
                'url' => route('overtime-requests.index'),
            ],
            [
                'key' => 'shift_swaps',
                'label' => 'Tukar Shift',
                'count' => $swapCount,
                'icon' => 'fa-exchange-alt',
                'color' => '#7c3aed',
                'bg' => '#f5f3ff',
                'url' => route('action-center.index'),
            ],
            [
                'key' => 'rain_edit_requests',
                'label' => 'Request Edit Stik Hujan',
                'count' => $rainEditCount,
                'icon' => 'fa-cloud-rain',
                'color' => '#0284c7',
                'bg' => '#e0f2fe',
                'url' => route('daily-reports.index'),
            ],
            [
                'key' => 'shortfall_settlements',
                'label' => 'Penyelesaian Kurang Setoran',
                'count' => $shortfallCount,
                'icon' => 'fa-balance-scale',
                'color' => '#dc2626',
                'bg' => '#fef2f2',
                'url' => route('action-center.index'),
            ],
        ];

        $totalPending = $loansCount + $overtimeCount + $swapCount + $rainEditCount + $shortfallCount;

        return [
            'visible' => true,
            'total_pending' => $totalPending,
            'categories' => $categories,
        ];
    }

    /**
     * Ringkasan "Status Pengajuan Saya" milik operator sendiri (Kasbon, Lembur, Tukar Shift).
     */
    public function getOperatorSubmissionSummary(Operator $operator): array
    {
        $submissions = [];

        if (Schema::hasTable('employee_loans')) {
            $loans = EmployeeLoan::where('operator_id', $operator->id)
                ->latest('created_at')
                ->limit(5)
                ->get();
            foreach ($loans as $l) {
                $submissions[] = [
                    'jenis' => 'Kasbon',
                    'tanggal' => $l->tanggal ? $l->tanggal->format('d M Y') : '-',
                    'keterangan' => 'Rp ' . number_format((float) $l->jumlah, 0, ',', '.'),
                    'status' => $l->status ?? 'pending',
                    'sort_at' => $l->created_at?->timestamp ?? 0,
                ];
            }
        }

        if (Schema::hasTable('overtime_requests')) {
            $overtimes = OvertimeRequest::where('operator_id', $operator->id)
                ->latest('created_at')
                ->limit(5)
                ->get();
            foreach ($overtimes as $ot) {
                $submissions[] = [
                    'jenis' => 'Izin Lembur',
                    'tanggal' => $ot->tanggal ? $ot->tanggal->format('d M Y') : '-',
                    'keterangan' => number_format((float) $ot->jam_lembur, 1, ',', '.') . ' jam',
                    'status' => $ot->status ?? 'pending',
                    'sort_at' => $ot->created_at?->timestamp ?? 0,
                ];
            }
        }

        if (Schema::hasTable('shift_swaps')) {
            $swaps = ShiftSwap::with('shiftSchedule')
                ->where('operator_asal_id', $operator->id)
                ->latest('created_at')
                ->limit(5)
                ->get();
            foreach ($swaps as $sw) {
                $submissions[] = [
                    'jenis' => 'Tukar Shift',
                    'tanggal' => $sw->shiftSchedule?->tanggal ? $sw->shiftSchedule->tanggal->format('d M Y') : '-',
                    'keterangan' => $sw->alasan ?: 'Pengajuan tukar shift',
                    'status' => $sw->status ?? 'pending',
                    'sort_at' => $sw->created_at?->timestamp ?? 0,
                ];
            }
        }

        usort($submissions, fn ($a, $b) => $b['sort_at'] <=> $a['sort_at']);

        return array_slice($submissions, 0, 8);
    }

    private function emptySummary(): array
    {
        return [
            'visible' => false,
            'total_pending' => 0,
            'categories' => [],
        ];
    }
}
