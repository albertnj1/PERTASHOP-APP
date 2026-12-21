@extends('layouts.master')

@section('title', $isOperator ? 'Izin Lembur Saya' : 'Lembur & Approval Operator')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $isOperator ? 'Izin Lembur Saya' : 'Lembur & Approval Operator' }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                @if($isOperator)
                    Ajukan izin lembur ke Super Admin atau pantau penugasan lembur yang diberikan untuk Anda.
                @else
                    Tugaskan lembur langsung kepada operator atau setujui pengajuan izin lembur dari operator.
                @endif
            </p>
        </div>

        <form method="GET" action="{{ route('overtime-requests.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="month" name="bulan" value="{{ $selectedMonth }}"
                class="h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-600">

            @if(!$isOperator)
                <select name="shop_id"
                    class="h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    <option value="all" {{ $selectedShopId === 'all' ? 'selected' : '' }}>Semua Pertashop</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}" {{ (string) $selectedShopId === (string) $shop->id ? 'selected' : '' }}>
                            {{ $shop->nama }}
                        </option>
                    @endforeach
                </select>

                <select name="status"
                    class="h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    <option value="all" {{ $selectedStatus === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="approved" {{ $selectedStatus === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ $selectedStatus === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            @endif

            <button type="submit"
                class="h-11 px-4 rounded-lg bg-[#14261b] text-white text-sm font-semibold hover:bg-emerald-950 transition focus:outline-none focus:ring-2 focus:ring-emerald-600">
                Tampilkan
            </button>
        </form>
    </div>

    <!-- Aturan Kebijakan Lembur -->
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex items-start gap-3">
        <i class="fas fa-circle-info mt-0.5 text-amber-600"></i>
        <div>
            <span class="font-semibold">Ketentuan Perhitungan Lembur:</span>
            Bekerja melebihi 8 jam tanpa penugasan dari Super Admin atau pengajuan izin lembur yang disetujui <strong>tidak dihitung sebagai lembur</strong> pada sistem penggajian. Hanya lembur berstatus <strong>Disetujui</strong> yang masuk ke slip gaji.
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Ringkasan KPI -->
    @php
        $approvedRequests = $requests->where('status', 'approved');
        $totalApprovedHours = (float) $approvedRequests->sum('jam_lembur');
        $totalPending = $requests->where('status', 'pending')->count();
        $totalRejected = $requests->where('status', 'rejected')->count();
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Catatan</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $requests->count() }}</div>
            <div class="text-xs text-slate-500 mt-1">Periode {{ $selectedMonth }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-600">Menunggu Approval</div>
            <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ $totalPending }}</div>
            <div class="text-xs text-slate-500 mt-1">Perlu keputusan Super Admin</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Disetujui</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ $approvedRequests->count() }}</div>
            <div class="text-xs text-slate-500 mt-1">Masuk hitungan payroll</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Jam Disetujui</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($totalApprovedHours, 1, ',', '.') }} jam</div>
            <div class="text-xs text-slate-500 mt-1">Ditolak: {{ $totalRejected }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Pengajuan (Operator) atau Penugasan Langsung (Super Admin) -->
        @if($isOperator || in_array(auth()->user()->role, ['super-admin', 'super_admin', 'superadmin'], true))
            <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
                <h2 class="text-base font-bold text-slate-900 mb-1">
                    {{ $isOperator ? 'Ajukan Izin Lembur' : 'Tugaskan Lembur Operator' }}
                </h2>
                <p class="text-xs text-slate-500 mb-4">
                    @if($isOperator)
                        Pengajuan akan berstatus Menunggu hingga disetujui Super Admin.
                    @else
                        Penugasan dari Super Admin otomatis berstatus Disetujui dan dihitung di payroll.
                    @endif
                </p>

                <form method="POST" action="{{ route('overtime-requests.store') }}" class="space-y-4">
                    @csrf

                    @if(!$isOperator)
                        <div>
                            <label for="operator_id" class="block text-xs font-semibold text-slate-700 mb-1">Pilih Operator</label>
                            <select id="operator_id" name="operator_id" required
                                class="w-full h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                <option value="">-- Pilih Operator --</option>
                                @foreach($operators as $op)
                                    <option value="{{ $op->id }}" {{ old('operator_id') == $op->id ? 'selected' : '' }}>
                                        {{ $op->user->name ?? 'Operator #' . $op->id }} ({{ $op->shop->nama ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="tanggal" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lembur</label>
                        <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required
                            class="w-full h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="jam_lembur" class="block text-xs font-semibold text-slate-700 mb-1">Durasi (Jam)</label>
                            <input id="jam_lembur" type="number" name="jam_lembur" step="0.5" min="0.5" max="16"
                                value="{{ old('jam_lembur', '2') }}" required
                                class="w-full h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        </div>

                        <div>
                            <label for="jenis" class="block text-xs font-semibold text-slate-700 mb-1">Jenis Lembur</label>
                            <select id="jenis" name="jenis" required
                                class="w-full h-11 px-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                <option value="biasa" {{ old('jenis') === 'biasa' ? 'selected' : '' }}>Lembur Biasa</option>
                                <option value="hari_raya" {{ old('jenis') === 'hari_raya' ? 'selected' : '' }}>Hari Raya</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="alasan" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ $isOperator ? 'Alasan / Keperluan Lembur' : 'Catatan Penugasan (Opsional)' }}
                        </label>
                        <textarea id="alasan" name="alasan" rows="3" {{ $isOperator ? 'required' : '' }}
                            placeholder="{{ $isOperator ? 'Contoh: Pengganti shift malam / bongkar BBM' : 'Contoh: Tugas piket tambahan tutup buku' }}"
                            class="w-full p-3 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">{{ old('alasan') }}</textarea>
                    </div>

                    <button type="submit"
                        class="w-full h-11 rounded-lg bg-[#047857] text-white text-sm font-semibold hover:bg-emerald-800 transition focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        {{ $isOperator ? 'Kirim Pengajuan Lembur' : 'Simpan Penugasan Lembur' }}
                    </button>
                </form>
            </div>
        @endif

        <!-- Tabel Daftar Lembur -->
        <div class="{{ ($isOperator || in_array(auth()->user()->role, ['super-admin', 'super_admin', 'superadmin'], true)) ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">
                    {{ $isOperator ? 'Riwayat Izin & Penugasan Lembur' : 'Daftar Pengajuan & Penugasan Lembur' }}
                </h2>
                <span class="text-xs font-medium text-slate-500">{{ $requests->count() }} data</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</th>
                            @if(!$isOperator)
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Operator / Cabang</th>
                            @endif
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Durasi & Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Sumber & Keterangan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($requests as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 whitespace-nowrap font-medium text-slate-900 tabular-nums">
                                    {{ $item->tanggal ? $item->tanggal->format('d/m/Y') : '-' }}
                                </td>

                                @if(!$isOperator)
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-slate-900">{{ $item->operator->user->name ?? 'Operator #' . $item->operator_id }}</div>
                                        <div class="text-xs text-slate-500">{{ $item->shop->nama ?? '-' }}</div>
                                    </td>
                                @endif

                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 tabular-nums">{{ number_format((float) $item->jam_lembur, 1, ',', '.') }} jam</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $item->jenis === 'hari_raya' ? 'Hari Raya' : 'Lembur Biasa' }}
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 max-w-xs">
                                    <div class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $item->sumber === 'penugasan_admin' ? 'bg-slate-100 text-slate-700' : 'bg-blue-50 text-blue-700' }} mb-1">
                                        {{ $item->sumber === 'penugasan_admin' ? 'Penugasan Super Admin' : 'Pengajuan Operator' }}
                                    </div>
                                    <div class="text-xs text-slate-700">{{ $item->alasan ?: '-' }}</div>
                                    @if($item->catatan_admin)
                                        <div class="text-[11px] text-slate-500 mt-1">Catatan: {{ $item->catatan_admin }}</div>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($item->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            Disetujui
                                        </span>
                                    @elseif($item->status === 'rejected')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            Ditolak
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                            Menunggu
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if(!$isOperator && in_array(auth()->user()->role, ['super-admin', 'super_admin', 'superadmin'], true))
                                            @if($item->status === 'pending')
                                                <form method="POST" action="{{ route('overtime-requests.approve', $item) }}" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                        class="min-h-[36px] px-3 py-1.5 rounded-lg bg-[#047857] text-white text-xs font-semibold hover:bg-emerald-800 transition">
                                                        Setujui
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('overtime-requests.reject', $item) }}" class="inline"
                                                    onsubmit="return confirm('Tolak pengajuan lembur ini?');">
                                                    @csrf
                                                    <button type="submit"
                                                        class="min-h-[36px] px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 transition">
                                                        Tolak
                                                    </button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('overtime-requests.destroy', $item) }}" class="inline"
                                                onsubmit="return confirm('Hapus catatan lembur ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="min-h-[36px] px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-100 transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        @elseif($isOperator && $item->status === 'pending' && $item->sumber === 'pengajuan_operator')
                                            <form method="POST" action="{{ route('overtime-requests.destroy', $item) }}" class="inline"
                                                onsubmit="return confirm('Batalkan pengajuan lembur ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="min-h-[36px] px-3 py-1.5 rounded-lg border border-red-200 text-red-700 text-xs font-semibold hover:bg-red-50 transition">
                                                    Batalkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isOperator ? 5 : 6 }}" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada data lembur pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
