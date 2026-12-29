<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyZoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_zone_is_created_then_updated(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $zone = ['latitude' => 33.5731, 'longitude' => -7.5898, 'radius' => 100];

        $this->getJson('/api/settings')->assertOk();
        $this->putJson('/api/settings', $zone)->assertOk();
        $this->putJson('/api/settings', [...$zone, 'radius' => 250])->assertOk();

        $this->assertDatabaseCount('company_settings', 1);
        $this->assertDatabaseHas('company_settings', ['radius' => 250]);
    }
}
