<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthletePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsClinic;
use Tests\TestCase;

class CareSessionPackageTest extends TestCase
{
    use RefreshDatabase, SeedsClinic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedClinic();
        $this->actingAs($this->practitioner);
    }

    public function test_a_session_debits_the_chosen_package_and_a_second_one_stops_at_zero(): void
    {
        $package = $this->packageFor($this->athlete, 1);

        $this->postJson('/api/v1/care-sessions', $this->sessionPayload($package))->assertCreated();
        $this->assertSame(0, $package->fresh()->sessions_remaining);
        $this->assertSame('exhausted', $package->fresh()->status->value);
        $this->assertDatabaseHas('package_ledgers', [
            'athlete_package_id' => $package->id,
            'delta' => -1,
        ]);

        $this->postJson('/api/v1/care-sessions', $this->sessionPayload($package))
            ->assertStatus(422);
    }

    public function test_it_debits_only_the_selected_package(): void
    {
        $first = $this->packageFor($this->athlete, 5);
        $second = $this->packageFor($this->athlete, 5);

        $this->postJson('/api/v1/care-sessions', $this->sessionPayload($second))->assertCreated();

        $this->assertSame(5, $first->fresh()->sessions_remaining);
        $this->assertSame(4, $second->fresh()->sessions_remaining);
    }

    public function test_an_expired_package_cannot_be_used(): void
    {
        $package = $this->packageFor($this->athlete, 4, now()->subDay()->toDateString());

        $this->postJson('/api/v1/care-sessions', $this->sessionPayload($package))->assertStatus(422);
        $this->assertSame('expired', $package->fresh()->status->value);
        $this->assertSame(4, $package->fresh()->sessions_remaining);
    }

    public function test_deleting_a_session_restores_the_credit(): void
    {
        $package = $this->packageFor($this->athlete, 2);
        $created = $this->postJson('/api/v1/care-sessions', $this->sessionPayload($package))->assertCreated();

        $this->deleteJson('/api/v1/care-sessions/'.$created->json('data.id'))->assertOk();

        $this->assertSame(2, $package->fresh()->sessions_remaining);
        $this->assertSame('active', $package->fresh()->status->value);
        $this->assertDatabaseHas('package_ledgers', [
            'athlete_package_id' => $package->id,
            'delta' => 1,
        ]);
    }

    public function test_a_package_from_another_athlete_is_rejected(): void
    {
        $package = $this->packageFor($this->secondAthlete, 3);

        $this->postJson('/api/v1/care-sessions', $this->sessionPayload($package))
            ->assertStatus(422)
            ->assertJsonValidationErrors('athlete_package_id');
    }

    private function packageFor(Athlete $athlete, int $remaining, ?string $expiresAt = null): AthletePackage
    {
        return AthletePackage::query()->create([
            'athlete_id' => $athlete->id,
            'package_plan_id' => $this->plan->id,
            'sessions_total' => $remaining,
            'sessions_remaining' => $remaining,
            'price_paid_mad' => 2500,
            'purchased_at' => now()->toDateString(),
            'expires_at' => $expiresAt ?? now()->addMonths(3)->toDateString(),
            'status' => 'active',
            'sold_by' => $this->admin->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(AthletePackage $package): array
    {
        return [
            'athlete_id' => $this->athlete->id,
            'practitioner_id' => $this->practitioner->id,
            'athlete_package_id' => $package->id,
            'technique_id' => $this->technique->id,
            'treated_area' => 'ischio-jambier droit',
            'vas_before' => 6,
            'vas_after' => 2,
            'notes' => 'Tension à la course.',
            'performed_at' => '2026-12-14 10:00:00',
        ];
    }
}
