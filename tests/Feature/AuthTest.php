<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_can_register_and_is_logged_in_without_admin_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'کاربر آزمایشی',
            'email' => 'customer@example.test',
            'password' => 'SecretPass!234',
            'password_confirmation' => 'SecretPass!234',
        ]);

        $response->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'customer@example.test')->firstOrFail();
        $this->assertNotEmpty($user->password);
        $this->assertNotSame('SecretPass!234', $user->password);
        $this->assertFalse($user->isStaff());
        $this->get('/admin')->assertForbidden();
    }

    public function test_login_with_valid_credentials_redirects_to_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'SecretPass!234', 'status' => 'active']);

        $this->post('/login', ['email' => $user->email, 'password' => 'SecretPass!234'])
            ->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_password_fails(): void
    {
        $user = User::factory()->create(['password' => 'SecretPass!234', 'status' => 'active']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = User::factory()->create(['password' => 'SecretPass!234', 'status' => 'suspended']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'SecretPass!234'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_dashboard_and_admin(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_customer_can_logout(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
