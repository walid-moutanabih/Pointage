<?php

namespace Tests\Feature;

use App\Models\Conge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-02 09:00:00');
        // fresh() loads the default leave balance (22 days) from the database
        $this->employee = User::factory()->create(['role' => 'employee'])->fresh();
    }

    public function test_an_employee_can_request_leave(): void
    {
        Sanctum::actingAs($this->employee);

        $this->postJson('/api/conges', [
            'date_debut' => '2026-03-10',
            'date_fin' => '2026-03-12',
            'type' => 'annuel',
        ])->assertSuccessful();

        $this->assertDatabaseHas('conges', [
            'user_id' => $this->employee->id,
            'statut' => 'en_attente',
        ]);
    }

    public function test_the_end_date_cannot_be_before_the_start_date(): void
    {
        Sanctum::actingAs($this->employee);

        $this->postJson('/api/conges', [
            'date_debut' => '2026-03-12',
            'date_fin' => '2026-03-10',
            'type' => 'annuel',
        ])->assertJsonValidationErrors('date_fin');

        $this->assertDatabaseCount('conges', 0);
    }

    public function test_approving_annual_leave_deducts_the_days_once(): void
    {
        $leave = $this->leave('annuel');
        $this->actAsAdmin();

        $this->putJson("/api/conges/{$leave->id}/validate")->assertOk();
        $this->putJson("/api/conges/{$leave->id}/validate")->assertStatus(400);

        $this->assertSame(19, $this->employee->fresh()->leave_balance);
    }

    public function test_sick_leave_does_not_change_the_balance(): void
    {
        $leave = $this->leave('maladie');
        $this->actAsAdmin();

        $this->putJson("/api/conges/{$leave->id}/validate")->assertOk();

        $this->assertSame(22, $this->employee->fresh()->leave_balance);
    }

    public function test_leave_is_refused_when_the_balance_is_too_low(): void
    {
        $this->employee->forceFill(['leave_balance' => 2])->save();
        $leave = $this->leave('annuel');
        $this->actAsAdmin();

        $this->putJson("/api/conges/{$leave->id}/validate")->assertStatus(400);

        $this->assertSame('en_attente', $leave->fresh()->statut);
    }

    public function test_cancelling_approved_leave_gives_the_days_back(): void
    {
        $leave = $this->leave('annuel');
        $this->actAsAdmin();

        $this->putJson("/api/conges/{$leave->id}/validate")->assertOk();
        $this->putJson("/api/conges/{$leave->id}/refuse")->assertOk();

        $this->assertSame(22, $this->employee->fresh()->leave_balance);
    }

    /** Three days of leave, waiting for approval */
    private function leave(string $type): Conge
    {
        return Conge::create([
            'user_id' => $this->employee->id,
            'date_debut' => '2026-03-10',
            'date_fin' => '2026-03-12',
            'type' => $type,
            'statut' => 'en_attente',
        ]);
    }

    private function actAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }
}
