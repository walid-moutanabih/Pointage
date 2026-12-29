<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Pointage;
use App\Models\QrCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const INSIDE = ['latitude' => 33.5731, 'longitude' => -7.5898];

    private const OUTSIDE = ['latitude' => 34.0209, 'longitude' => -6.8416];

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-02 08:00:00');
        CompanySetting::create([...self::INSIDE, 'radius' => 100]);
        $this->employee = User::factory()->create(['role' => 'employee']);
        Sanctum::actingAs($this->employee);
    }

    public function test_scans_alternate_between_entry_and_exit(): void
    {
        $this->scan()->assertOk()->assertJson(['type' => 'entree']);
        $this->travel(4)->hours();
        $this->scan()->assertOk()->assertJson(['type' => 'sortie']);
        $this->travel(1)->hours();
        $this->scan()->assertOk()->assertJson(['type' => 'entree']);
    }

    public function test_a_forgotten_exit_does_not_affect_the_next_day(): void
    {
        $this->scan()->assertJson(['type' => 'entree']);
        $this->travel(1)->days();

        $this->scan()->assertJson(['type' => 'entree']);
    }

    public function test_an_expired_qr_code_is_refused(): void
    {
        $code = $this->qrCode();
        $this->travel(16)->minutes();

        $this->postJson('/api/pointage', ['code' => $code, ...self::INSIDE])
            ->assertStatus(400);

        $this->assertDatabaseCount('pointages', 0);
    }

    public function test_a_position_outside_the_zone_is_refused(): void
    {
        $this->postJson('/api/pointage', ['code' => $this->qrCode(), ...self::OUTSIDE])
            ->assertForbidden();

        $this->assertDatabaseCount('pointages', 0);
    }

    public function test_an_employee_cannot_scan_for_a_colleague(): void
    {
        $colleague = User::factory()->create(['role' => 'employee']);

        $this->postJson('/api/pointage', [
            'code' => $this->qrCode(),
            'user_id' => $colleague->id,
            ...self::INSIDE,
        ])->assertForbidden();

        $this->assertSame(0, Pointage::count());
    }

    private function scan()
    {
        return $this->postJson('/api/pointage', ['code' => $this->qrCode(), ...self::INSIDE]);
    }

    private function qrCode(): string
    {
        return QrCode::create([
            'code' => fake()->unique()->lexify('??????????'),
            'is_active' => true,
            'expires_at' => now()->addMinutes(15),
        ])->code;
    }
}
