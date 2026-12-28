<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsClinic;
use Tests\TestCase;

class AppointmentConflictTest extends TestCase
{
    use RefreshDatabase, SeedsClinic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedClinic();
        $this->actingAs($this->admin);
    }

    public function test_it_books_a_slot_inside_opening_hours(): void
    {
        $this->postJson('/api/v1/appointments', $this->appointmentPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'scheduled');
    }

    public function test_it_rejects_a_resource_overlap(): void
    {
        $this->postJson('/api/v1/appointments', $this->appointmentPayload())->assertCreated();

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'practitioner_id' => $this->secondPractitioner->id,
            'athlete_id' => $this->secondAthlete->id,
            'starts_at' => '2026-12-14 09:30:00',
            'ends_at' => '2026-12-14 10:30:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'resource_overlap');
    }

    public function test_it_rejects_a_practitioner_overlap(): void
    {
        $this->postJson('/api/v1/appointments', $this->appointmentPayload())->assertCreated();

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'resource_id' => $this->secondRoom->id,
            'athlete_id' => $this->secondAthlete->id,
            'starts_at' => '2026-12-14 09:30:00',
            'ends_at' => '2026-12-14 10:30:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'practitioner_overlap');
    }

    public function test_it_rejects_an_athlete_overlap(): void
    {
        $this->postJson('/api/v1/appointments', $this->appointmentPayload())->assertCreated();

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'resource_id' => $this->secondRoom->id,
            'practitioner_id' => $this->secondPractitioner->id,
            'starts_at' => '2026-12-14 09:30:00',
            'ends_at' => '2026-12-14 10:30:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'athlete_overlap');
    }

    public function test_a_cancelled_appointment_frees_the_slot(): void
    {
        $created = $this->postJson('/api/v1/appointments', $this->appointmentPayload())->assertCreated();

        $this->putJson('/api/v1/appointments/'.$created->json('data.id'), $this->appointmentPayload([
            'status' => 'cancelled',
        ]))->assertOk();

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'athlete_id' => $this->secondAthlete->id,
            'practitioner_id' => $this->secondPractitioner->id,
        ]))->assertCreated();
    }

    public function test_a_no_show_still_occupies_the_slot(): void
    {
        $created = $this->postJson('/api/v1/appointments', $this->appointmentPayload())->assertCreated();

        $this->putJson('/api/v1/appointments/'.$created->json('data.id'), $this->appointmentPayload([
            'status' => 'no_show',
        ]))->assertOk();

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'athlete_id' => $this->secondAthlete->id,
            'practitioner_id' => $this->secondPractitioner->id,
        ]))->assertStatus(422)->assertJsonPath('code', 'resource_overlap');
    }

    public function test_rescheduling_a_slot_does_not_conflict_with_itself(): void
    {
        $created = $this->postJson('/api/v1/appointments', $this->appointmentPayload())->assertCreated();

        $this->putJson('/api/v1/appointments/'.$created->json('data.id'), $this->appointmentPayload([
            'notes' => 'Apporter une tenue.',
        ]))->assertOk()->assertJsonPath('data.notes', 'Apporter une tenue.');
    }

    public function test_it_rejects_sunday_lunch_break_and_saturday_afternoon(): void
    {
        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'starts_at' => '2026-12-13 10:00:00',
            'ends_at' => '2026-12-13 11:00:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'outside_hours');

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'starts_at' => '2026-12-14 14:30:00',
            'ends_at' => '2026-12-14 15:30:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'outside_hours');

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'starts_at' => '2026-12-14 13:30:00',
            'ends_at' => '2026-12-14 16:30:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'outside_hours');

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'starts_at' => '2026-12-12 14:00:00',
            'ends_at' => '2026-12-12 15:00:00',
        ]))->assertStatus(422)->assertJsonPath('code', 'outside_hours');

        $this->postJson('/api/v1/appointments', $this->appointmentPayload([
            'starts_at' => '2026-12-12 09:00:00',
            'ends_at' => '2026-12-12 10:00:00',
        ]))->assertCreated();
    }
}
