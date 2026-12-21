<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogoutPreventBackHistoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_pages_send_no_cache_headers_and_redirect_after_logout_for_all_roles(): void
    {
        $roles = ['super-admin', 'admin', 'operator', 'investor'];

        foreach ($roles as $idx => $role) {
            $user = User::create([
                'name' => "User {$role}",
                'email' => "backtest_{$role}_{$idx}@example.test",
                'role' => $role,
                'is_active' => true,
                'password' => Hash::make('secret123'),
            ]);

            $dashRes = $this->actingAs($user)->get('/');
            $dashRes->assertStatus(200);
            $cacheControl = (string) $dashRes->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('no-cache', $cacheControl);
            $this->assertStringContainsString('must-revalidate', $cacheControl);
            $this->assertSame('no-cache', $dashRes->headers->get('Pragma'));
            $dashRes->assertSee('pageshow', false);

            $logoutRes = $this->post(route('logout'));
            $logoutRes->assertRedirect(route('login'));

            $afterLogout = $this->get('/');
            $afterLogout->assertRedirect(route('login'));

            $loginPage = $this->get(route('login'));
            $loginPage->assertStatus(200);
            $loginPage->assertSee('popstate', false);
            $loginPage->assertSee('loginLock', false);
            $loginPage->assertSee('toggle-password-btn', false);
            $loginPage->assertDontSee('Ingat saya');
        }
    }
}
