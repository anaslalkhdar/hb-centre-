<?php

namespace Tests\Concerns;

use App\Models\Athlete;
use App\Models\BusinessHourWindow;
use App\Models\PackagePlan;
use App\Models\Resource;
use App\Models\Service;
use App\Models\Technique;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;

trait SeedsClinic
{
    protected User $admin;

    protected User $practitioner;

    protected User $secondPractitioner;

    protected User $secretary;

    protected Resource $room;

    protected Resource $secondRoom;

    protected Athlete $athlete;

    protected Athlete $secondAthlete;

    protected Technique $technique;

    protected PackagePlan $plan;

    protected function seedClinic(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = $this->makeUser('Hamza', 'hamza@hbcenter.test', 'admin');
        $this->practitioner = $this->makeUser('Sara El Filali', 'sara@hbcenter.test', 'practitioner', 'physiotherapy');
        $this->secondPractitioner = $this->makeUser('Omar Benjelloun', 'omar@hbcenter.test', 'practitioner', 'osteopathy');
        $this->secretary = $this->makeUser('Nadia Cherkaoui', 'nadia@hbcenter.test', 'secretary');

        $this->room = Resource::query()->create([
            'name' => 'Salle kinésithérapie',
            'code' => 'kinesio_room',
            'color' => '#0f766e',
            'sort_order' => 1,
        ]);
        $this->secondRoom = Resource::query()->create([
            'name' => 'Salle ostéopathie',
            'code' => 'osteo_room',
            'color' => '#b45309',
            'sort_order' => 2,
        ]);

        foreach ([1, 2, 3, 4, 5] as $weekday) {
            BusinessHourWindow::query()->create(['weekday' => $weekday, 'opens_at' => '09:00:00', 'closes_at' => '14:00:00']);
            BusinessHourWindow::query()->create(['weekday' => $weekday, 'opens_at' => '16:00:00', 'closes_at' => '19:00:00']);
        }
        BusinessHourWindow::query()->create(['weekday' => 6, 'opens_at' => '09:00:00', 'closes_at' => '13:00:00']);

        $service = Service::query()->create(['name' => 'Kinésithérapie', 'slug' => 'physiotherapy', 'sort_order' => 1]);
        $this->plan = PackagePlan::query()->create([
            'name' => 'Pack 10 séances',
            'code' => 'pack_10',
            'service_id' => $service->id,
            'sessions_included' => 10,
            'validity_days' => 180,
            'price_mad' => 2500,
        ]);
        $this->technique = Technique::query()->create([
            'name' => 'Thérapie manuelle',
            'slug' => 'manual-therapy',
            'sort_order' => 1,
        ]);

        $this->athlete = $this->makeAthlete('Youssef', 'Amrani', '0611111101');
        $this->secondAthlete = $this->makeAthlete('Imane', 'Berrada', '0611111102');
    }

    protected function makeUser(string $name, string $email, string $role, ?string $specialty = null): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'HbCenter-Demo-2026!',
            'locale' => 'fr',
            'is_active' => true,
        ]);
        $user->assignRole($role);

        if ($specialty !== null) {
            $user->practitionerProfile()->create([
                'specialty' => $specialty,
                'calendar_color' => '#0f766e',
                'is_bookable' => true,
            ]);
        }

        return $user;
    }

    protected function makeAthlete(string $first, string $last, string $phone): Athlete
    {
        return Athlete::query()->create([
            'first_name' => $first,
            'last_name' => $last,
            'phone' => $phone,
            'gender' => 'male',
            'birth_date' => '2004-03-12',
            'level' => 'amateur',
            'booking_source' => 'phone',
            'medical_history' => 'secret-history',
            'current_injury' => 'secret-injury',
            'clinical_notes' => 'secret-notes',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function appointmentPayload(array $overrides = []): array
    {
        return array_merge([
            'athlete_id' => $this->athlete->id,
            'practitioner_id' => $this->practitioner->id,
            'resource_id' => $this->room->id,
            'starts_at' => '2026-12-14 09:00:00',
            'ends_at' => '2026-12-14 10:00:00',
        ], $overrides);
    }
}
