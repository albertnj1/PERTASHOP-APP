<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Corporation;
use App\Models\Investor;
use App\Models\Operator;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QaBugBashRouteSmokeTest extends TestCase
{
    use DatabaseTransactions;

    private function seedRoles(): array
    {
        $corp = Corporation::create([
            'nama' => 'PT QA Corp',
            'email' => 'qa@test.local',
            'telepon' => '08123456789',
            'alamat' => 'Banyumas',
        ]);

        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'QA Shop',
            'kode' => '4P.99901',
            'alamat' => 'Baturraden',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 0,
            'skala' => 21,
            'is_active' => true,
            'is_shift_based' => true,
        ]);

        $superAdmin = User::factory()->create(['role' => 'super-admin', 'is_active' => true]);

        $adminUser = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $admin = Admin::create([
            'user_id' => $adminUser->id,
            'shop_id' => $shop->id,
            'nama' => 'QA Admin',
        ]);
        DB::table('admin_shops')->insert([
            'admin_id' => $admin->id,
            'shop_id' => $shop->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $investorUser = User::factory()->create(['role' => 'investor', 'is_active' => true]);
        $investor = Investor::create([
            'user_id' => $investorUser->id,
            'nama' => 'QA Investor',
        ]);
        $investor->shops()->attach($shop->id, ['persentase' => 100, 'nominal' => 50000000]);

        $operatorUser = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        Operator::create([
            'user_id' => $operatorUser->id,
            'shop_id' => $shop->id,
            'nama' => 'QA Operator',
            'kode_operator' => 'QAOP1',
            'is_active' => true,
        ]);

        return [$superAdmin, $adminUser, $investorUser, $operatorUser];
    }

    public function test_all_main_routes_render_without_500_or_404(): void
    {
        [$superAdmin, $adminUser, $investorUser, $operatorUser] = $this->seedRoles();

        $superAdminRoutes = [
            route('dashboard'),
            route('action-center.index'),
            route('daily-reports.index'),
            route('monitoring.daily-reports'),
            route('purchases.index'),
            route('incomings.index'),
            route('test-pumps.index'),
            route('spendings.index'),
            route('prices.index'),
            route('laba-kotor.index'),
            route('laba-bersih.index'),
            route('modal.index'),
            route('profit-sharing.index'),
            route('monthly-reports.index'),
            route('backdate-excel-files.index'),
            route('admins.index'),
            route('operators.index'),
            route('investors.index'),
            route('shops.index'),
            route('corporations.index'),
            route('kolektans.index'),
            route('shift-schedules.index'),
            route('payroll-systems.index'),
            route('payroll.index'),
            route('employee-loans.index'),
            route('overtime-requests.index'),
            route('account.settings'),
        ];

        $failures = [];
        foreach ($superAdminRoutes as $uri) {
            $res = $this->actingAs($superAdmin)->get($uri);
            if ($res->getStatusCode() >= 400) {
                $failures[] = "SUPERADMIN {$uri} -> HTTP {$res->getStatusCode()}";
            }
        }

        foreach ([
            route('dashboard'),
            route('daily-reports.index'),
            route('shift-schedules.index'),
            route('employee-loans.index'),
            route('overtime-requests.index'),
        ] as $uri) {
            $res = $this->actingAs($adminUser)->get($uri);
            if ($res->getStatusCode() >= 400) {
                $failures[] = "ADMIN {$uri} -> HTTP {$res->getStatusCode()}";
            }
        }

        foreach ([
            route('dashboard'),
            route('laba-kotor.index'),
            route('laba-bersih.index'),
            route('modal.index'),
            route('profit-sharing.index'),
            route('shift-schedules.index'),
        ] as $uri) {
            $res = $this->actingAs($investorUser)->get($uri);
            if ($res->getStatusCode() >= 400) {
                $failures[] = "INVESTOR {$uri} -> HTTP {$res->getStatusCode()}";
            }
        }

        foreach ([
            route('dashboard'),
            route('daily-reports.index'),
            route('operator.performa'),
            route('operator.presensi'),
            route('employee-loans.index'),
            route('overtime-requests.index'),
        ] as $uri) {
            $res = $this->actingAs($operatorUser)->get($uri);
            if ($res->getStatusCode() >= 400) {
                $failures[] = "OPERATOR {$uri} -> HTTP {$res->getStatusCode()}";
            }
        }

        $this->assertSame([], $failures, "Route failures:\n" . implode("\n", $failures));
    }
}
