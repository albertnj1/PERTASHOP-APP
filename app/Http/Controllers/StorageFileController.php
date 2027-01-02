<?php

namespace App\Http\Controllers;

use App\Models\BackdateExcelFile;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\ShiftSchedule;
use Illuminate\Support\Facades\Auth;

class StorageFileController extends Controller
{
    public function serve(string $path)
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $baseDir = realpath(storage_path('app/public'));
        $target = $baseDir
            ? realpath($baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized))
            : false;

        if (!$baseDir || !$target || strpos($target, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($target)) {
            abort(404);
        }

        $user = Auth::user();
        $role = $user?->role;

        if (!in_array($role, ['super-admin', 'super_admin', 'superadmin'], true)) {
            $this->authorizePathForUser($normalized, $user);
        }

        return response()->file($target);
    }

    private function authorizePathForUser(string $normalized, $user): void
    {
        $role = $user?->role;
        $shopId = null;
        $operatorId = null;

        if ($schedule = ShiftSchedule::where('foto_bukti', $normalized)->first()) {
            $shopId = (int) $schedule->shop_id;
            $operatorId = (int) $schedule->operator_id;
        } elseif ($backdate = BackdateExcelFile::where('file_path', $normalized)->first()) {
            $shopId = (int) $backdate->shop_id;
        } elseif ($op = Operator::where('pas_foto', $normalized)->first()) {
            $shopId = (int) $op->shop_id;
            $operatorId = (int) $op->id;
        } elseif ($report = DailyReport::where('foto_stik', $normalized)->first()) {
            $shopId = (int) $report->shop_id;
            $operatorId = (int) $report->operator_id;
        }

        if ($role === 'admin') {
            $allowedShops = $this->getAdminShopIds();
            if ($shopId === null || !in_array($shopId, $allowedShops, true)) {
                abort(403, 'Anda tidak memiliki akses ke berkas cabang lain.');
            }
            return;
        }

        if ($role === 'investor') {
            $allowedShops = $user->investor?->shops?->pluck('id')->map(fn ($id) => (int) $id)->toArray() ?? [];
            if ($shopId === null || !in_array($shopId, $allowedShops, true)) {
                abort(403, 'Anda tidak memiliki akses ke berkas cabang ini.');
            }
            return;
        }

        if ($role === 'operator') {
            $myOp = $user->operator;
            if (!$myOp || ($operatorId !== (int) $myOp->id && $shopId !== (int) $myOp->shop_id)) {
                abort(403, 'Anda tidak memiliki akses ke berkas milik operator/cabang lain.');
            }
            return;
        }

        abort(403, 'Akses berkas ditolak.');
    }
}
