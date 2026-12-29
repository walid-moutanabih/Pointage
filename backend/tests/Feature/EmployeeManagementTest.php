<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($this->admin);
    }

    public function test_an_employee_can_keep_the_same_email(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->putJson("/api/employees/{$employee->id}", [
            'name' => 'Nouveau Nom',
            'email' => $employee->email,
        ])->assertOk();

        $this->assertSame('Nouveau Nom', $employee->fresh()->name);
    }

    public function test_an_email_already_used_is_refused(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->putJson("/api/employees/{$employee->id}", [
            'name' => 'Test',
            'email' => $this->admin->email,
        ])->assertJsonValidationErrors('email');
    }

    public function test_an_admin_account_cannot_be_deleted(): void
    {
        $this->deleteJson("/api/employees/{$this->admin->id}")->assertNotFound();

        $this->assertModelExists($this->admin);
    }
}
