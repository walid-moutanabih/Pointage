<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_working_token(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson("/api/conges/employee/{$user->id}")
            ->assertOk();
    }

    public function test_login_refuses_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong',
        ])->assertUnauthorized();
    }

    public function test_logout_deletes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_visitor_cannot_use_the_api(): void
    {
        // get() instead of getJson(): the answer must be 401 even without a JSON header
        $this->get('/api/employees')->assertUnauthorized();
        $this->get('/api/reports')->assertUnauthorized();
    }

    public function test_an_employee_cannot_use_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'employee']));

        $this->getJson('/api/employees')->assertForbidden();
    }

    public function test_an_admin_can_use_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/employees')->assertOk();
    }

    public function test_an_employee_cannot_read_another_employees_data(): void
    {
        $other = User::factory()->create(['role' => 'employee']);
        Sanctum::actingAs(User::factory()->create(['role' => 'employee']));

        $this->getJson("/api/pointages/history/{$other->id}")->assertForbidden();
        $this->getJson("/api/dashboard/employee/{$other->id}")->assertForbidden();
    }
}
