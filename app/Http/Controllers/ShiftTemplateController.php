<?php

namespace App\Http\Controllers;

use App\Models\ShiftTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShiftTemplateController extends Controller
{
    private function authorizeManager(): void
    {
        $role = Auth::user()?->role;
        if (!in_array($role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Super Admin atau Admin yang dapat mengelola Master Shift.');
        }
    }

    public function store(Request $request)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'shop_id'            => 'nullable|exists:shops,id',
            'kode'               => 'required|string|max:20',
            'nama'               => 'required|string|max:100',
            'shift_ke'           => 'nullable|integer|min:1|max:20',
            'jam_mulai'          => 'required|date_format:H:i',
            'jam_selesai'        => 'required|date_format:H:i',
            'grace_period_menit' => 'nullable|integer|min:0|max:180',
            'warna'              => 'nullable|string|max:30',
            'urutan'             => 'nullable|integer|min:1|max:999',
        ]);

        $jamMulai = $validated['jam_mulai'] . ':00';
        $jamSelesai = $validated['jam_selesai'] . ':00';
        $durasiJam = ShiftTemplate::calculateDurationHours($jamMulai, $jamSelesai);

        $maxShiftKe = (int) (ShiftTemplate::max('shift_ke') ?? 0);
        $shiftKe = $validated['shift_ke'] ?? max(1, $maxShiftKe + 1);

        $tpl = ShiftTemplate::create([
            'shop_id'            => $validated['shop_id'] ?? null,
            'shift_ke'           => $shiftKe,
            'kode'               => strtoupper(trim($validated['kode'])),
            'nama'               => trim($validated['nama']),
            'jam_mulai'          => $jamMulai,
            'jam_selesai'        => $jamSelesai,
            'durasi_jam'         => $durasiJam,
            'grace_period_menit' => (int) ($validated['grace_period_menit'] ?? 0),
            'warna'              => $validated['warna'] ?: '#15803d',
            'urutan'             => (int) ($validated['urutan'] ?? (ShiftTemplate::count() + 1)),
            'is_active'          => true,
        ]);

        \App\Models\AuditLog::log(
            action: 'SHIFT_TEMPLATE_CREATE',
            modelType: ShiftTemplate::class,
            modelId: $tpl->id,
            description: "Menambah Master Shift {$tpl->kode} ({$tpl->nama}) {$validated['jam_mulai']}-{$validated['jam_selesai']}.",
            shopId: $tpl->shop_id ? (int) $tpl->shop_id : null
        );

        return back()->with('success', 'Master Shift baru berhasil ditambahkan.');
    }

    public function update(Request $request, ShiftTemplate $shiftTemplate)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'kode'               => 'required|string|max:20',
            'nama'               => 'required|string|max:100',
            'shift_ke'           => 'nullable|integer|min:1|max:20',
            'jam_mulai'          => 'required|date_format:H:i',
            'jam_selesai'        => 'required|date_format:H:i',
            'grace_period_menit' => 'nullable|integer|min:0|max:180',
            'warna'              => 'nullable|string|max:30',
            'urutan'             => 'nullable|integer|min:1|max:999',
        ]);

        $jamMulai = $validated['jam_mulai'] . ':00';
        $jamSelesai = $validated['jam_selesai'] . ':00';
        $durasiJam = ShiftTemplate::calculateDurationHours($jamMulai, $jamSelesai);

        $shiftTemplate->update([
            'kode'               => strtoupper(trim($validated['kode'])),
            'nama'               => trim($validated['nama']),
            'shift_ke'           => $validated['shift_ke'] ?? $shiftTemplate->shift_ke,
            'jam_mulai'          => $jamMulai,
            'jam_selesai'        => $jamSelesai,
            'durasi_jam'         => $durasiJam,
            'grace_period_menit' => (int) ($validated['grace_period_menit'] ?? 0),
            'warna'              => $validated['warna'] ?: $shiftTemplate->warna,
            'urutan'             => (int) ($validated['urutan'] ?? $shiftTemplate->urutan),
        ]);

        \App\Models\AuditLog::log(
            action: 'SHIFT_TEMPLATE_UPDATE',
            modelType: ShiftTemplate::class,
            modelId: $shiftTemplate->id,
            description: "Memperbarui Master Shift {$shiftTemplate->kode} ({$shiftTemplate->nama}) {$validated['jam_mulai']}-{$validated['jam_selesai']}.",
            shopId: $shiftTemplate->shop_id ? (int) $shiftTemplate->shop_id : null
        );

        return back()->with('success', "Master Shift '{$shiftTemplate->nama}' berhasil diperbarui (riwayat absensi & gaji lama tetap terjaga).");
    }

    public function toggleActive(ShiftTemplate $shiftTemplate)
    {
        $this->authorizeManager();

        $shiftTemplate->update([
            'is_active' => !$shiftTemplate->is_active,
        ]);

        $label = $shiftTemplate->is_active ? 'diaktifkan' : 'dinonaktifkan';
        \App\Models\AuditLog::log(
            action: 'SHIFT_TEMPLATE_TOGGLE',
            modelType: ShiftTemplate::class,
            modelId: $shiftTemplate->id,
            description: "Master Shift {$shiftTemplate->kode} ({$shiftTemplate->nama}) {$label}.",
            shopId: $shiftTemplate->shop_id ? (int) $shiftTemplate->shop_id : null
        );

        return back()->with('success', "Master Shift '{$shiftTemplate->nama}' berhasil {$label}.");
    }
}
