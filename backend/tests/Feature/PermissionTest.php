<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsClinic;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase, SeedsClinic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedClinic();
    }

    public function test_the_secretary_does_not_receive_medical_fields(): void
    {
        $response = $this->actingAs($this->secretary)
            ->getJson('/api/v1/athletes/'.$this->athlete->id)
            ->assertOk();

        $this->assertArrayNotHasKey('medical_history', $response->json('data'));
        $this->assertArrayNotHasKey('current_injury', $response->json('data'));
        $this->assertArrayNotHasKey('clinical_notes', $response->json('data'));
        $this->assertStringNotContainsString('secret-history', $response->getContent());
    }

    public function test_the_practitioner_receives_medical_fields(): void
    {
        $this->actingAs($this->practitioner)
            ->getJson('/api/v1/athletes/'.$this->athlete->id)
            ->assertOk()
            ->assertJsonPath('data.medical_history', 'secret-history')
            ->assertJsonPath('data.current_injury', 'secret-injury')
            ->assertJsonPath('data.clinical_notes', 'secret-notes');
    }

    public function test_the_secretary_cannot_write_medical_fields(): void
    {
        $this->actingAs($this->secretary)->putJson('/api/v1/athletes/'.$this->athlete->id, [
            'first_name' => 'Youssef',
            'last_name' => 'Amrani',
            'phone' => '0611111101',
            'gender' => 'male',
            'birth_date' => '2004-03-12',
            'level' => 'amateur',
            'booking_source' => 'phone',
            'medical_history' => 'modifié par la secrétaire',
            'current_injury' => 'modifié',
            'clinical_notes' => 'modifié',
        ])->assertOk();

        $this->assertSame('secret-history', $this->athlete->fresh()->medical_history);
        $this->assertSame('secret-injury', $this->athlete->fresh()->current_injury);
    }

    public function test_the_secretary_cannot_read_care_sessions_or_manage_users(): void
    {
        $this->actingAs($this->secretary)->getJson('/api/v1/care-sessions')->assertForbidden();
        $this->actingAs($this->secretary)->postJson('/api/v1/users', [])->assertForbidden();
    }

    public function test_the_practitioner_cannot_read_payments(): void
    {
        $this->actingAs($this->practitioner)->getJson('/api/v1/payments')->assertForbidden();
    }

    public function test_revenue_is_present_only_for_the_admin(): void
    {
        $service = Service::query()->firstOrFail();
        Payment::query()->create([
            'athlete_id' => $this->athlete->id,
            'service_id' => $service->id,
            'amount_mad' => 2500,
            'method' => 'cash',
            'paid_at' => now(),
            'receipt_number' => 'RC-2026-00001',
            'recorded_by' => $this->admin->id,
        ]);

        $admin = $this->actingAs($this->admin)->getJson('/api/v1/dashboard')->assertOk();
        $this->assertArrayHasKey('revenue', $admin->json('data'));
        $this->assertEquals(2500, $admin->json('data.revenue.total'));

        $secretary = $this->actingAs($this->secretary)->getJson('/api/v1/dashboard')->assertOk();
        $this->assertArrayNotHasKey('revenue', $secretary->json('data'));

        $practitioner = $this->actingAs($this->practitioner)->getJson('/api/v1/dashboard')->assertOk();
        $this->assertArrayNotHasKey('revenue', $practitioner->json('data'));
    }

    public function test_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/login', [
                'email' => 'hamza@hbcenter.test',
                'password' => 'mauvais-mot-de-passe',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/login', [
            'email' => 'hamza@hbcenter.test',
            'password' => 'mauvais-mot-de-passe',
        ])->assertStatus(429);
    }
}
