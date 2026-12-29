<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Conge;
use App\Models\Pointage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AbsenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-02 23:00:00');
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_only_missing_employees_are_marked_absent(): void
    {
        $present = $this->employee();
        $onLeave = $this->employee();
        $missing = $this->employee();

        Pointage::create([
            'user_id' => $present->id,
            'type' => 'entree',
            'latitude' => 33.5,
            'longitude' => -7.6,
            'pointed_at' => now()->setTime(8, 0),
        ]);
        Conge::create([
            'user_id' => $onLeave->id,
            'date_debut' => '2026-03-01',
            'date_fin' => '2026-03-03',
            'type' => 'annuel',
            'statut' => 'valide',
        ]);

        // Twice: the second run must not create duplicates
        $this->artisan('absences:generate')->assertSuccessful();
        $this->artisan('absences:generate')->assertSuccessful();

        $this->assertDatabaseCount('absences', 1);
        $this->assertDatabaseHas('absences', ['user_id' => $missing->id]);
    }

    public function test_a_justification_is_stored_privately(): void
    {
        $employee = $this->employee();
        $absence = $this->absence($employee);
        Sanctum::actingAs($employee);

        $this->postJson('/api/absences/justify', [
            'absence_id' => $absence->id,
            'reason' => 'Rendez-vous médical',
            'document' => UploadedFile::fake()->create('certificat.pdf', 100, 'application/pdf'),
        ])->assertOk();

        $path = $absence->fresh()->justification_file;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        $this->get("/api/absences/{$absence->id}/document")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->get("/api/absences/{$absence->id}/document")->assertOk();
    }

    public function test_a_script_cannot_be_uploaded(): void
    {
        $employee = $this->employee();
        $absence = $this->absence($employee);
        Sanctum::actingAs($employee);

        $this->postJson('/api/absences/justify', [
            'absence_id' => $absence->id,
            'reason' => 'Test',
            'document' => UploadedFile::fake()->createWithContent('page.php', '<?php echo 1;'),
        ])->assertJsonValidationErrors('document');
    }

    public function test_an_employee_cannot_justify_someone_elses_absence(): void
    {
        $absence = $this->absence($this->employee());
        Sanctum::actingAs($this->employee());

        $this->postJson('/api/absences/justify', [
            'absence_id' => $absence->id,
            'reason' => 'Test',
        ])->assertNotFound();
    }

    public function test_a_processed_absence_cannot_be_justified_again(): void
    {
        $employee = $this->employee();
        $absence = $this->absence($employee);
        $absence->update(['status' => 'justifiee']);
        Sanctum::actingAs($employee);

        $this->postJson('/api/absences/justify', [
            'absence_id' => $absence->id,
            'reason' => 'Test',
        ])->assertStatus(400);
    }

    private function employee(): User
    {
        return User::factory()->create(['role' => 'employee']);
    }

    private function absence(User $employee): Absence
    {
        return Absence::create([
            'user_id' => $employee->id,
            'date' => '2026-03-02',
        ])->fresh();
    }
}
