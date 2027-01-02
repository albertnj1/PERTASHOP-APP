<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Corporation;
use App\Models\Incoming;
use App\Models\Operator;
use App\Models\Purchase;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IncomingMidnightLockTest extends TestCase
{
    use DatabaseTransactions;

    private function asUser(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function seedFixture(): array
    {
        $corp = Corporation::create([
            'nama' => 'PT Incoming Lock Corp',
            'email' => 'inc@test.local',
            'telepon' => '081234567893',
            'alamat' => 'Banyumas',
        ]);

        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang Incoming Lock',
            'kode' => '4P.INC.01',
            'alamat' => 'Jl. Raya Banyumas',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 1000.000,
            'skala' => 10,
            'is_active' => true,
        ]);

        $otherShop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang Incoming Lain',
            'kode' => '4P.INC.02',
            'alamat' => 'Jl. Lain',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 1000.000,
            'skala' => 10,
            'is_active' => true,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin Inc',
            'email' => 'superadmin.inc@test.local',
            'role' => 'super-admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $adminUser = User::create([
            'name' => 'Admin Inc',
            'email' => 'admin.inc@test.local',
            'role' => 'admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        Admin::create(['user_id' => $adminUser->id, 'shop_id' => $shop->id]);

        $opUser = User::create([
            'name' => 'Operator Inc',
            'email' => 'op.inc@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $operator = Operator::create([
            'user_id' => $opUser->id,
            'shop_id' => $shop->id,
            'status' => 'aktif',
        ]);

        $supplier = Supplier::create([
            'nama' => 'Depot Pertamina Maos',
            'alamat' => 'Cilacap',
        ]);

        $purchase = Purchase::create([
            'no_so' => 'SO-INC-001',
            'shop_id' => $shop->id,
            'supplier_id' => $supplier->id,
            'volume' => 10000,
            'total_bayar' => 120000000,
        ]);

        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $yesterdayStr = Carbon::now('Asia/Jakarta')->subDay()->toDateString();

        $todayIncoming = Incoming::create([
            'purchase_id' => $purchase->id,
            'shop_id' => $shop->id,
            'operator_id' => $operator->id,
            'incoming_date' => $todayStr,
            'volume' => 5000,
            'sopir' => 'Budi',
            'no_polisi' => 'R 1234 AB',
            'stik_awal' => 100,
            'stik_akhir' => 600,
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $yesterdayIncoming = Incoming::create([
            'purchase_id' => $purchase->id,
            'shop_id' => $shop->id,
            'operator_id' => $operator->id,
            'incoming_date' => $yesterdayStr,
            'volume' => 5000,
            'sopir' => 'Andi',
            'no_polisi' => 'R 5678 CD',
            'stik_awal' => 100,
            'stik_akhir' => 600,
            'created_at' => Carbon::now('Asia/Jakarta')->subDay(),
        ]);

        $otherPurchase = Purchase::create([
            'no_so' => 'SO-INC-002',
            'shop_id' => $otherShop->id,
            'supplier_id' => $supplier->id,
            'volume' => 5000,
            'total_bayar' => 60000000,
        ]);
        $otherIncoming = Incoming::create([
            'purchase_id' => $otherPurchase->id,
            'shop_id' => $otherShop->id,
            'operator_id' => $operator->id,
            'incoming_date' => $yesterdayStr,
            'volume' => 5000,
            'sopir' => 'Candra',
            'no_polisi' => 'R 9999 EF',
            'stik_awal' => 100,
            'stik_akhir' => 600,
            'created_at' => Carbon::now('Asia/Jakarta')->subDay(),
        ]);

        return compact('shop', 'otherShop', 'superAdmin', 'adminUser', 'opUser', 'operator', 'purchase', 'todayIncoming', 'yesterdayIncoming', 'otherIncoming');
    }

    public function test_operator_can_edit_and_delete_today_incoming_but_blocked_past_midnight(): void
    {
        $f = $this->seedFixture();
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        // Operator CAN access edit page & update & delete today's incoming
        $this->asUser($f['opUser'])
            ->get(route('incomings.edit', $f['todayIncoming']->id))
            ->assertOk();

        $this->asUser($f['opUser'])
            ->put(route('incomings.update', $f['todayIncoming']->id), [
                'incoming_date' => $todayStr,
                'purchase_id' => $f['purchase']->id,
                'sopir' => 'Budi Updated',
                'no_polisi' => 'R 1234 AB',
                'stik_awal' => 100,
                'stik_akhir' => 600,
            ])
            ->assertRedirect(route('incomings.index'));

        $this->asUser($f['opUser'])
            ->delete(route('incomings.destroy', $f['todayIncoming']->id))
            ->assertOk();

        // Operator BLOCKED (403) on yesterday's incoming (> 23:59)
        $this->asUser($f['opUser'])
            ->get(route('incomings.edit', $f['yesterdayIncoming']->id))
            ->assertStatus(403);

        $this->asUser($f['opUser'])
            ->put(route('incomings.update', $f['yesterdayIncoming']->id), [
                'incoming_date' => $f['yesterdayIncoming']->incoming_date,
                'purchase_id' => $f['purchase']->id,
                'sopir' => 'Hacked',
                'no_polisi' => 'R 5678 CD',
                'stik_awal' => 100,
                'stik_akhir' => 600,
            ])
            ->assertStatus(403);

        $this->asUser($f['opUser'])
            ->delete(route('incomings.destroy', $f['yesterdayIncoming']->id))
            ->assertStatus(403);

        // DataTable hides edit/delete and shows "Terkunci (>23:59)" badge for yesterday's incoming
        $json = $this->asUser($f['opUser'])
            ->getJson(route('incomings.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json('data');

        $yesterdayRow = collect($json)->firstWhere('id', $f['yesterdayIncoming']->id);
        $this->assertNotNull($yesterdayRow);
        $this->assertStringContainsString('Terkunci (&gt;23:59)', $yesterdayRow['action']);
        $this->assertStringNotContainsString('btn-delete', $yesterdayRow['action']);
    }

    public function test_admin_and_superadmin_can_edit_and_delete_past_midnight_with_shop_scoping(): void
    {
        $f = $this->seedFixture();

        // Admin Cabang CAN edit & update own shop's yesterday incoming
        $this->asUser($f['adminUser'])
            ->get(route('incomings.edit', $f['yesterdayIncoming']->id))
            ->assertOk();

        $this->asUser($f['adminUser'])
            ->put(route('incomings.update', $f['yesterdayIncoming']->id), [
                'incoming_date' => Carbon::now('Asia/Jakarta')->subDay()->toDateString(),
                'purchase_id' => $f['purchase']->id,
                'sopir' => 'Andi Admin Edit',
                'no_polisi' => 'R 5678 CD',
                'stik_awal' => 100,
                'stik_akhir' => 600,
            ])
            ->assertRedirect(route('incomings.index'));

        $this->assertTrue(
            AuditLog::where('action', 'INCOMING_UPDATE')
                ->where('model_id', $f['yesterdayIncoming']->id)
                ->exists()
        );

        // Admin Cabang CANNOT access other shop's incoming (IDOR -> 403)
        $this->asUser($f['adminUser'])
            ->get(route('incomings.edit', $f['otherIncoming']->id))
            ->assertStatus(403);

        // Superadmin CAN delete yesterday incoming (and any shop)
        $this->asUser($f['superAdmin'])
            ->delete(route('incomings.destroy', $f['yesterdayIncoming']->id))
            ->assertOk();

        $this->assertTrue(
            AuditLog::where('action', 'INCOMING_DELETE')
                ->where('model_id', $f['yesterdayIncoming']->id)
                ->exists()
        );
    }
}
