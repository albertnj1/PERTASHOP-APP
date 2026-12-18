<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\Investor;
use App\Models\Operator;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OperatorInvestorScopeTest extends TestCase
{
    use DatabaseTransactions;

    protected User $investorUser;
    protected Investor $investor;
    protected Shop $investedShop;
    protected Shop $otherShop;
    protected Operator $investedOperator;
    protected Operator $otherOperator;

    protected function setUp(): void
    {
        parent::setUp();

        $corp = Corporation::create([
            'nama'   => 'PT Test Investor Scope',
            'alamat' => 'Banyumas',
        ]);

        $this->investedShop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Pertashop Investasi A',
            'kode'           => '4P.11111',
            'alamat'         => 'Alamat A',
        ]);

        $this->otherShop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Pertashop Bukan Investasi B',
            'kode'           => '4P.22222',
            'alamat'         => 'Alamat B',
        ]);

        $this->investorUser = User::create([
            'name'     => 'Investor Eko Test',
            'email'    => 'investor.eko.test@pertashop.com',
            'role'     => 'investor',
            'password' => Hash::make('password123'),
        ]);

        $this->investor = Investor::create([
            'user_id' => $this->investorUser->id,
        ]);

        $this->investor->shops()->attach($this->investedShop->id, [
            'persentase' => 100,
            'nominal'    => 100000000,
        ]);

        $opUserA = User::create([
            'name'     => 'Operator Cabang Investasi',
            'email'    => 'op.investasi@pertashop.com',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->investedOperator = Operator::create([
            'user_id' => $opUserA->id,
            'shop_id' => $this->investedShop->id,
            'alamat'  => 'Kemutug',
        ]);

        $opUserB = User::create([
            'name'     => 'Operator Cabang Lain Rahasia',
            'email'    => 'op.lain@pertashop.com',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->otherOperator = Operator::create([
            'user_id' => $opUserB->id,
            'shop_id' => $this->otherShop->id,
            'alamat'  => 'Bukan Cabang Eko',
        ]);
    }

    public function test_investor_index_only_shows_operators_from_invested_shops(): void
    {
        $response = $this->actingAs($this->investorUser)->get(route('operators.index'));

        $response->assertOk();
        $response->assertSee('Operator Cabang Investasi');
        $response->assertSee('Pertashop Investasi A');
        $response->assertDontSee('Operator Cabang Lain Rahasia');
        $response->assertDontSee('Pertashop Bukan Investasi B');
    }

    public function test_investor_ajax_only_returns_operators_from_invested_shops(): void
    {
        $response = $this->actingAs($this->investorUser)
            ->getJson(route('operators.index'), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $response->assertJsonFragment(['id' => $this->investedOperator->id]);
        $response->assertJsonMissing(['id' => $this->otherOperator->id]);
    }

    public function test_investor_can_view_own_shop_operator_but_forbidden_for_other_shop_operator(): void
    {
        $this->actingAs($this->investorUser)
            ->get(route('operators.show', $this->investedOperator->id))
            ->assertOk();

        $this->actingAs($this->investorUser)
            ->get(route('operators.show', $this->otherOperator->id))
            ->assertForbidden();
    }

    public function test_investor_cannot_create_edit_or_delete_operators(): void
    {
        $this->actingAs($this->investorUser)
            ->get(route('operators.create'))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->get(route('operators.edit', $this->investedOperator->id))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->delete(route('operators.destroy', $this->investedOperator->id))
            ->assertForbidden();
    }
}
