<a href="{{ route('dashboard') }}" class="brand" style="display:flex;">
  <div class="mark">P</div>
  <b>PERTASHOP</b>
</a>

<div class="profile">
  @php
    $sidebarAvatar = (Auth::user()?->role === 'operator' && Auth::user()?->operator?->pas_foto)
        ? route('storage.file', ['path' => Auth::user()->operator->pas_foto])
        : null;
  @endphp
  <div class="avatar" style="overflow: hidden;">
    @if($sidebarAvatar)
      <img src="{{ $sidebarAvatar }}" alt="{{ Auth::user()->name ?? 'User' }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;">
    @else
      {{ strtoupper(substr(Auth::user()->name ?? 'User', 0, 2)) }}
    @endif
  </div>
  <div>
    <div class="name">{{ Auth::user()->name ?? 'User' }}</div>
    <div class="role text-uppercase">
      @if(in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin']))
        Super Admin
      @elseif(Auth::user()->role === 'admin')
        Admin Cabang
      @elseif(Auth::user()->role === 'investor')
        Investor
      @elseif(Auth::user()->role === 'operator')
        Operator
      @else
        {{ Auth::user()->role }}
      @endif
    </div>
  </div>
</div>

<nav style="text-transform: uppercase;">
@php
  $sidebarPendingApprovals = 0;
  try {
      if (Auth::check() && in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
          $sidebarPendingApprovals = app(\App\Services\ApprovalCenterService::class)->getPendingSummaryForUser(Auth::user())['total_pending'] ?? 0;
      }
  } catch (\Throwable $e) {
      $sidebarPendingApprovals = 0;
  }
@endphp

{{-- 1. SUPER ADMIN MENU (ALL ACCESS) --}}
@if(in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin']))

  <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
    DASHBOARD
  </a>

  <a href="{{ route('action-center.index') }}" class="nav-item d-flex align-items-center justify-content-between {{ request()->routeIs('action-center.*') ? 'active' : '' }}">
    <span>ACTION CENTER</span>
    @if($sidebarPendingApprovals > 0)
      <span class="badge badge-danger" style="font-size: 10px; padding: 2px 7px; border-radius: 9999px; font-weight: 800; background: #dc2626; color: #ffffff;">{{ $sidebarPendingApprovals }}</span>
    @endif
  </a>

  <div class="nav-group-label">OPERASIONAL</div>
  <a href="{{ route('daily-reports.index') }}" class="nav-item {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
    LAPORAN HARIAN
  </a>
  <a href="{{ route('monitoring.daily-reports') }}" class="nav-item {{ request()->routeIs('monitoring.daily-reports*') ? 'active' : '' }}">
    PANTAUAN REKAP HARIAN
  </a>
  <a href="{{ route('purchases.index') }}" class="nav-item {{ request()->routeIs('purchases.*') || request()->routeIs('so-orders.*') ? 'active' : '' }}">
    PEMBELIAN &amp; ORDER SO
  </a>
  <a href="{{ route('incomings.index') }}" class="nav-item {{ request()->routeIs('incomings.*') ? 'active' : '' }}">
    PENERIMAAN
  </a>
  <a href="{{ route('test-pumps.index') }}" class="nav-item {{ request()->routeIs('test-pumps.*') ? 'active' : '' }}">
    TEST PUMP
  </a>
  <a href="{{ route('spendings.index') }}" class="nav-item {{ request()->routeIs('spendings.*') ? 'active' : '' }}">
    PENGELUARAN
  </a>
  <a href="{{ route('prices.index') }}" class="nav-item {{ request()->routeIs('prices.*') ? 'active' : '' }}">
    PERUBAHAN HARGA
  </a>

  <div class="nav-group-label">LAPORAN</div>
  <a href="{{ route('laba-kotor.index') }}" class="nav-item {{ request()->routeIs('laba-kotor.*') ? 'active' : '' }}">LABA KOTOR</a>
  <a href="{{ route('laba-bersih.index') }}" class="nav-item {{ request()->routeIs('laba-bersih.*') ? 'active' : '' }}">LABA BERSIH</a>
  <a href="{{ route('modal.index') }}" class="nav-item {{ request()->routeIs('modal.*') ? 'active' : '' }}">REKAP MODAL</a>
  <a href="{{ route('profit-sharing.index') }}" class="nav-item {{ request()->routeIs('profit-sharing.*') ? 'active' : '' }}">PROFIT SHARING</a>
  <a href="{{ route('monthly-reports.index') }}" class="nav-item {{ request()->routeIs('monthly-reports.*') ? 'active' : '' }}">LAPORAN BULANAN</a>
  <a href="{{ route('analytics.benchmarking') }}" class="nav-item {{ request()->routeIs('analytics.benchmarking') ? 'active' : '' }}">LEADERBOARD CABANG</a>
  <a href="{{ route('bank-reconciliation.index') }}" class="nav-item {{ request()->routeIs('bank-reconciliation.*') ? 'active' : '' }}">REKONSILIASI BANK</a>
  <a href="{{ route('backdate-excel-files.index') }}" class="nav-item {{ request()->routeIs('backdate-excel-files.*') ? 'active' : '' }}">UPLOAD FILE BACKDATE</a>

  <div class="nav-group-label">MASTER DATA</div>
  <a href="{{ route('admins.index') }}" class="nav-item {{ request()->routeIs('admins.*') ? 'active' : '' }}">ADMIN CABANG</a>
  <a href="{{ route('operators.index') }}" class="nav-item {{ request()->routeIs('operators.*') ? 'active' : '' }}">OPERATOR</a>
  <a href="{{ route('investors.index') }}" class="nav-item {{ request()->routeIs('investors.*') ? 'active' : '' }}">INVESTOR</a>
  <a href="{{ route('shops.index') }}" class="nav-item {{ request()->routeIs('shops.*') ? 'active' : '' }}">PERTASHOP</a>
  <a href="{{ route('corporations.index') }}" class="nav-item {{ request()->routeIs('corporations.*') ? 'active' : '' }}">BADAN USAHA</a>
  <a href="{{ route('prices.index') }}" class="nav-item {{ request()->routeIs('prices.index') ? 'active' : '' }}">HARGA MASTER</a>
  <a href="{{ route('kolektans.index') }}" class="nav-item {{ request()->routeIs('kolektans.*') ? 'active' : '' }}">KOLEKTAN</a>

  <div class="nav-group-label">HUMAN RESOURCE</div>
  <a href="{{ route('shift-schedules.index') }}" class="nav-item {{ request()->routeIs('shift-schedules.*') ? 'active' : '' }}">JADWAL SHIFT</a>
  <a href="{{ route('payroll-systems.index') }}" class="nav-item {{ request()->routeIs('payroll-systems.*') || request()->routeIs('payroll.*') ? 'active' : '' }}">SISTEM PENGGAJIAN</a>
  <a href="{{ route('employee-loans.index') }}" class="nav-item {{ request()->routeIs('employee-loans.*') ? 'active' : '' }}">KASBON &amp; APPROVAL</a>
  @php
    $pendingOvertimeCount = 0;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('overtime_requests')) {
            $pendingOvertimeCount = \App\Models\OvertimeRequest::where('status', 'pending')->count();
        }
    } catch (\Throwable $e) {
        $pendingOvertimeCount = 0;
    }
  @endphp
  <a href="{{ route('overtime-requests.index') }}" class="nav-item d-flex align-items-center justify-content-between {{ request()->routeIs('overtime-requests.*') ? 'active' : '' }}">
    <span>LEMBUR &amp; APPROVAL</span>
    @if($pendingOvertimeCount > 0)
      <span class="badge badge-warning" style="font-size: 10px; padding: 2px 7px; border-radius: 9999px; font-weight: 800; background: #f59e0b; color: #ffffff;">{{ $pendingOvertimeCount }}</span>
    @endif
  </a>

  <div class="nav-group-label">SISTEM</div>
  <a href="{{ route('audit-logs.index') }}" class="nav-item {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">LOG AKTIVITAS AUDIT</a>
  <a href="{{ route('system-logs.index') }}" class="nav-item {{ request()->routeIs('system-logs.*') ? 'active' : '' }}">LOG ERROR SISTEM</a>

@endif

{{-- 1B. ADMIN CABANG MENU (OPERASIONAL & HR CABANG SENDIRI) --}}
@if(Auth::user()->role === 'admin')

  <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
    DASHBOARD CABANG
  </a>

  <a href="{{ route('action-center.index') }}" class="nav-item d-flex align-items-center justify-content-between {{ request()->routeIs('action-center.*') ? 'active' : '' }}">
    <span>ACTION CENTER</span>
    @if($sidebarPendingApprovals > 0)
      <span class="badge badge-danger" style="font-size: 10px; padding: 2px 7px; border-radius: 9999px; font-weight: 800; background: #dc2626; color: #ffffff;">{{ $sidebarPendingApprovals }}</span>
    @endif
  </a>

  <div class="nav-group-label">OPERASIONAL CABANG</div>
  <a href="{{ route('daily-reports.index') }}" class="nav-item {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
    LAPORAN HARIAN
  </a>
  <a href="{{ route('purchases.index') }}" class="nav-item {{ request()->routeIs('purchases.*') || request()->routeIs('so-orders.*') ? 'active' : '' }}">
    PEMBELIAN &amp; ORDER SO
  </a>
  <a href="{{ route('incomings.index') }}" class="nav-item {{ request()->routeIs('incomings.*') ? 'active' : '' }}">
    PENERIMAAN
  </a>
  <a href="{{ route('test-pumps.index') }}" class="nav-item {{ request()->routeIs('test-pumps.*') ? 'active' : '' }}">
    TEST PUMP
  </a>
  <a href="{{ route('spendings.index') }}" class="nav-item {{ request()->routeIs('spendings.*') ? 'active' : '' }}">
    PENGELUARAN
  </a>
  <a href="{{ route('prices.index') }}" class="nav-item {{ request()->routeIs('prices.*') ? 'active' : '' }}">
    INFO HARGA BBM
  </a>
  <a href="{{ route('bank-reconciliation.index') }}" class="nav-item {{ request()->routeIs('bank-reconciliation.*') ? 'active' : '' }}">
    REKONSILIASI BANK
  </a>

  <div class="nav-group-label">MASTER &amp; HR CABANG</div>
  <a href="{{ route('shops.index') }}" class="nav-item {{ request()->routeIs('shops.*') ? 'active' : '' }}">PERTASHOP SAYA</a>
  <a href="{{ route('operators.index') }}" class="nav-item {{ request()->routeIs('operators.*') ? 'active' : '' }}">OPERATOR</a>
  <a href="{{ route('investors.index') }}" class="nav-item {{ request()->routeIs('investors.*') ? 'active' : '' }}">INVESTOR</a>
  <a href="{{ route('kolektans.index') }}" class="nav-item {{ request()->routeIs('kolektans.*') ? 'active' : '' }}">KOLEKTAN</a>
  <a href="{{ route('shift-schedules.index') }}" class="nav-item {{ request()->routeIs('shift-schedules.*') ? 'active' : '' }}">JADWAL SHIFT</a>
  <a href="{{ route('employee-loans.index') }}" class="nav-item {{ request()->routeIs('employee-loans.*') ? 'active' : '' }}">KASBON &amp; APPROVAL</a>
  @php
    $pendingAdminOvertimeCount = 0;
    try {
        $adminShopIds = Auth::user()->admin ? Auth::user()->admin->getShopIds() : [];
        if (!empty($adminShopIds) && \Illuminate\Support\Facades\Schema::hasTable('overtime_requests')) {
            $pendingAdminOvertimeCount = \App\Models\OvertimeRequest::whereIn('shop_id', $adminShopIds)->where('status', 'pending')->count();
        }
    } catch (\Throwable $e) {
        $pendingAdminOvertimeCount = 0;
    }
  @endphp
  <a href="{{ route('overtime-requests.index') }}" class="nav-item d-flex align-items-center justify-content-between {{ request()->routeIs('overtime-requests.*') ? 'active' : '' }}">
    <span>LEMBUR &amp; APPROVAL</span>
    @if($pendingAdminOvertimeCount > 0)
      <span class="badge badge-warning" style="font-size: 10px; padding: 2px 7px; border-radius: 9999px; font-weight: 800; background: #f59e0b; color: #ffffff;">{{ $pendingAdminOvertimeCount }}</span>
    @endif
  </a>

@endif

{{-- 2. INVESTOR MENU (BUSINESS VIEWER ONLY) --}}
@if(Auth::user()->role === 'investor')

  <a href="{{ route('investor.dashboard') }}" class="nav-item {{ request()->routeIs('investor.dashboard') ? 'active' : '' }}">
    DASHBOARD INVESTOR
  </a>

  <div class="nav-group-label">OUTLET SAYA</div>
  <a href="{{ route('investor.dashboard') }}" class="nav-item {{ request()->routeIs('investor.dashboard') ? 'active' : '' }}">PERFORMA OUTLET</a>
  <a href="{{ route('analytics.benchmarking') }}" class="nav-item {{ request()->routeIs('analytics.benchmarking') ? 'active' : '' }}">LEADERBOARD CABANG</a>
  <a href="{{ route('daily-reports.index') }}" class="nav-item {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">LAPORAN HARIAN</a>
  <a href="{{ route('incomings.index') }}" class="nav-item {{ request()->routeIs('incomings.*') ? 'active' : '' }}">PENERIMAAN</a>
  <a href="{{ route('spendings.index') }}" class="nav-item {{ request()->routeIs('spendings.*') ? 'active' : '' }}">PENGELUARAN</a>

  <div class="nav-group-label">OPERATOR OUTLET</div>
  <a href="{{ route('operators.index') }}" class="nav-item {{ request()->routeIs('operators.*') ? 'active' : '' }}">DATA OPERATOR</a>
  <a href="{{ route('shift-schedules.index') }}" class="nav-item {{ request()->routeIs('shift-schedules.*') ? 'active' : '' }}">JADWAL SHIFT</a>
  <a href="{{ route('employee-loans.index') }}" class="nav-item {{ request()->routeIs('employee-loans.*') ? 'active' : '' }}">KASBON</a>
  <a href="{{ route('payroll-systems.index') }}" class="nav-item {{ request()->routeIs('payroll-systems.*') || request()->routeIs('payroll.*') ? 'active' : '' }}">REKAP PENGGAJIAN</a>

  <div class="nav-group-label">FINANCE</div>
  <a href="{{ route('laba-kotor.index') }}" class="nav-item {{ request()->routeIs('laba-kotor.*') ? 'active' : '' }}">LABA KOTOR</a>
  <a href="{{ route('laba-bersih.index') }}" class="nav-item {{ request()->routeIs('laba-bersih.*') ? 'active' : '' }}">LABA BERSIH</a>
  <a href="{{ route('profit-sharing.index') }}" class="nav-item {{ request()->routeIs('profit-sharing.*') ? 'active' : '' }}">PROFIT SHARING</a>
  <a href="{{ route('finance.cashflow') }}" class="nav-item {{ request()->routeIs('finance.cashflow') ? 'active' : '' }}">DASHBOARD CASH FLOW</a>

@endif

{{-- 3. OPERATOR MENU (FIELD EXECUTOR ONLY) --}}
@if(Auth::user()->role === 'operator')

  <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
    DASHBOARD OPERATOR
  </a>

  <div class="nav-group-label">OPERASIONAL</div>
  <a href="{{ route('daily-reports.index') }}" class="nav-item {{ request()->routeIs('daily-reports.*') ? 'active' : '' }}">
    LAPORAN HARIAN
  </a>
  <a href="{{ route('incomings.index') }}" class="nav-item {{ request()->routeIs('incomings.*') ? 'active' : '' }}">
    PENERIMAAN
  </a>
  <a href="{{ route('test-pumps.index') }}" class="nav-item {{ request()->routeIs('test-pumps.*') ? 'active' : '' }}">
    TEST PUMP
  </a>
  <a href="{{ route('spendings.index') }}" class="nav-item {{ request()->routeIs('spendings.*') ? 'active' : '' }}">
    PENGELUARAN
  </a>
  <a href="{{ route('prices.index') }}" class="nav-item {{ request()->routeIs('prices.*') ? 'active' : '' }}">
    PERUBAHAN HARGA
  </a>

  <div class="nav-group-label">PERSONAL</div>
  <a href="{{ route('operator.performa') }}" class="nav-item {{ request()->routeIs('operator.performa') ? 'active' : '' }}">
    PERFORMA SAYA
  </a>
  @php
    $operatorNoticeCount = 0;
    try {
        if (Auth::user()?->operator) {
            $operatorNoticeCount = \App\Models\ShiftSchedule::where('operator_id', Auth::user()->operator->id)
                ->whereDate('tanggal', \Carbon\Carbon::today())
                ->where(function($q) {
                    $q->where('status', 'libur')
                      ->orWhere(function($sub) {
                          $sub->whereNotNull('keterangan')->where('keterangan', '!=', '');
                      });
                })
                ->count();
        }
    } catch (\Throwable $e) {
        $operatorNoticeCount = 0;
    }
  @endphp
  <a href="{{ route('operator.presensi') }}" class="nav-item d-flex align-items-center justify-content-between {{ request()->routeIs('operator.presensi') ? 'active' : '' }}">
    <span>PRESENSI</span>
    @if($operatorNoticeCount > 0)
      <span class="badge badge-warning" style="font-size: 10px; padding: 2px 7px; border-radius: 9999px; font-weight: 800; background: #f59e0b; color: #ffffff;">{{ $operatorNoticeCount }}</span>
    @endif
  </a>
  <a href="{{ route('employee-loans.index') }}" class="nav-item {{ request()->routeIs('employee-loans.*') ? 'active' : '' }}">
    KASBON SAYA
  </a>
  <a href="{{ route('overtime-requests.index') }}" class="nav-item {{ request()->routeIs('overtime-requests.*') ? 'active' : '' }}">
    IZIN LEMBUR SAYA
  </a>

@endif

  <div class="nav-group-label">AKUN</div>
  @if(in_array(Auth::user()->role, ['super-admin', 'super_admin']))
  <a href="{{ route('account.settings') }}" class="nav-item {{ request()->routeIs('account.settings*') ? 'active' : '' }}">
    <i class="fas fa-user-cog mr-1"></i> PENGATURAN AKUN
  </a>
  @endif
  <a href="javascript:void(0)" onclick="confirmLogout(event)" class="nav-item">
    LOGOUT
  </a>

  <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
  </form>

</nav>

<script>
  function confirmLogout(e) {
      e.preventDefault();
      if (typeof Swal !== 'undefined') {
          Swal.fire({
              title: 'Konfirmasi Logout',
              text: 'Anda yakin ingin logout?',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonColor: '#184b2b',
              cancelButtonColor: '#7c8a79',
              confirmButtonText: 'Ya, Logout',
              cancelButtonText: 'Batal'
          }).then((result) => {
              if (result.isConfirmed) {
                  document.getElementById('logout-form').submit();
              }
          });
      } else {
          if (confirm('Anda yakin ingin logout?')) {
              document.getElementById('logout-form').submit();
          }
      }
  }

  // Preserve sidebar scroll position across page transitions
  (function() {
    function initSidebarScrollMemory() {
      const navEl = document.querySelector('.new-sidebar nav') || document.querySelector('.main-sidebar nav') || document.querySelector('nav');
      if (!navEl) return;

      // 1. Restore saved scroll position
      const savedScroll = sessionStorage.getItem('sidebar_scroll_pos');
      if (savedScroll !== null) {
        navEl.scrollTop = parseInt(savedScroll, 10);
      } else {
        // Fallback: Bring active menu item into view if first visit
        const activeItem = navEl.querySelector('.nav-item.active');
        if (activeItem) {
          activeItem.scrollIntoView({ block: 'nearest' });
        }
      }

      // 2. Save scroll position on scrolling
      navEl.addEventListener('scroll', function() {
        sessionStorage.setItem('sidebar_scroll_pos', navEl.scrollTop);
      }, { passive: true });

      // 3. Save scroll position when clicking any link
      navEl.querySelectorAll('a.nav-item').forEach(function(link) {
        link.addEventListener('click', function() {
          sessionStorage.setItem('sidebar_scroll_pos', navEl.scrollTop);
        });
      });
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initSidebarScrollMemory);
    } else {
      initSidebarScrollMemory();
    }
  })();
</script>
