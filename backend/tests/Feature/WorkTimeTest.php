<?php

namespace Tests\Feature;

use App\Models\Pointage;
use App\Models\User;
use App\Services\WorkTimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkTimeTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-02 18:30:00');
        $this->employee = User::factory()->create([
            'role' => 'employee',
            'created_at' => '2026-01-01',
        ]);
    }

    public function test_a_lunch_break_is_not_counted(): void
    {
        $this->scan('entree', '08:00');
        $this->scan('sortie', '12:00');
        $this->scan('entree', '13:00');
        $this->scan('sortie', '17:00');

        $service = new WorkTimeService();
        $minutes = $service->workedMinutes(Pointage::orderBy('pointed_at')->get());

        $this->assertSame(480, $minutes);
        $this->assertSame(0, $service->missingMinutes($minutes));
    }

    public function test_an_entry_without_exit_counts_for_nothing(): void
    {
        $this->scan('entree', '08:00');
        $this->scan('sortie', '10:05');
        $this->scan('entree', '11:00');

        $service = new WorkTimeService();
        $minutes = $service->workedMinutes(Pointage::orderBy('pointed_at')->get());

        $this->assertSame('2h5', $service->format($minutes));
    }

    public function test_dashboard_and_report_show_the_same_hours(): void
    {
        $this->scan('entree', '08:30');
        $this->scan('sortie', '14:30');

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson("/api/dashboard/employee/{$this->employee->id}")
            ->assertOk()
            ->assertJson(['worked_today' => '6h0', 'missing_today' => '2h0']);

        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.worked_hours', '6h0')
            ->assertJsonPath('0.missing_hours', '2h0')
            ->assertJsonPath('0.retard', true)
            ->assertJsonPath('0.status', 'Heures manquantes');
    }

    private function scan(string $type, string $time): void
    {
        Pointage::create([
            'user_id' => $this->employee->id,
            'type' => $type,
            'latitude' => 33.5,
            'longitude' => -7.6,
            'pointed_at' => "2026-03-02 {$time}:00",
        ]);
    }
}
