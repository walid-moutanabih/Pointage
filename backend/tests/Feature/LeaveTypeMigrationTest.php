<?php

namespace Tests\Feature;

use App\Models\Conge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveTypeMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_maternity_leave_can_be_stored(): void
    {
        $user = User::factory()->create();

        Conge::create([
            'user_id' => $user->id,
            'date_debut' => '2026-01-05',
            'date_fin' => '2026-01-09',
            'type' => 'maternite',
        ]);

        $this->assertDatabaseHas('conges', ['type' => 'maternite']);
    }
}
