<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Athlete;
use App\Models\BusinessHourWindow;
use App\Models\PackagePlan;
use App\Models\Resource;
use App\Models\Service;
use App\Models\Technique;
use App\Models\User;
use App\Services\AppointmentScheduler;
use App\Services\CareSessionRecorder;
use App\Services\PackageSeller;
use App\Support\CenterTime;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoClinicSeeder extends Seeder
{
    public const PASSWORD = 'HbCenter-Demo-2026!';

    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        $admin = $this->user('Hamza', 'hamza@hbcenter.test', 'admin');
        $sara = $this->user('Sara El Filali', 'sara@hbcenter.test', 'practitioner', 'physiotherapy', '#0f766e');
        $omar = $this->user('Omar Benjelloun', 'omar@hbcenter.test', 'practitioner', 'osteopathy', '#b45309');
        $this->user('Nadia Cherkaoui', 'nadia@hbcenter.test', 'secretary');

        $rooms = [
            'kinesio_room' => Resource::query()->create(['name' => 'Salle kinésithérapie', 'code' => 'kinesio_room', 'color' => '#0f766e', 'sort_order' => 1]),
            'osteo_room' => Resource::query()->create(['name' => 'Salle ostéopathie', 'code' => 'osteo_room', 'color' => '#b45309', 'sort_order' => 2]),
            'normatec' => Resource::query()->create(['name' => 'Normatec', 'code' => 'normatec', 'color' => '#0369a1', 'sort_order' => 3]),
            'vertimax' => Resource::query()->create(['name' => 'Vertimax', 'code' => 'vertimax', 'color' => '#7c3aed', 'sort_order' => 4]),
            'training_room' => Resource::query()->create(['name' => 'Salle training', 'code' => 'training_room', 'color' => '#be123c', 'sort_order' => 5]),
        ];

        foreach ([1, 2, 3, 4, 5] as $weekday) {
            BusinessHourWindow::query()->create(['weekday' => $weekday, 'opens_at' => '09:00:00', 'closes_at' => '14:00:00']);
            BusinessHourWindow::query()->create(['weekday' => $weekday, 'opens_at' => '16:00:00', 'closes_at' => '19:00:00']);
        }
        BusinessHourWindow::query()->create(['weekday' => 6, 'opens_at' => '09:00:00', 'closes_at' => '13:00:00']);

        $services = [
            'physiotherapy' => Service::query()->create(['name' => 'Kinésithérapie', 'slug' => 'physiotherapy', 'sort_order' => 1]),
            'osteopathy' => Service::query()->create(['name' => 'Ostéopathie', 'slug' => 'osteopathy', 'sort_order' => 2]),
            'normatec' => Service::query()->create(['name' => 'Normatec', 'slug' => 'normatec', 'sort_order' => 3]),
            'physical_preparation' => Service::query()->create(['name' => 'Préparation physique', 'slug' => 'physical-preparation', 'sort_order' => 4]),
            'other' => Service::query()->create(['name' => 'Autre', 'slug' => 'other', 'sort_order' => 5]),
        ];

        $techniques = [
            ['Dry needling', 'dry-needling'],
            ['Ventouses', 'cupping'],
            ['Graston', 'graston'],
            ['Kinesiotaping', 'kinesiotaping'],
            ['Hypervolt', 'hypervolt'],
            ['Thérapie manuelle', 'manual-therapy'],
            ['Normatec', 'normatec'],
            ['Massage sportif', 'sports-massage'],
        ];
        foreach ($techniques as $index => [$name, $slug]) {
            Technique::query()->create(['name' => $name, 'slug' => $slug, 'sort_order' => $index + 1]);
        }
        $manual = Technique::query()->where('slug', 'manual-therapy')->firstOrFail();

        $plans = [
            ['Séance unitaire', 'single', 1, 30, 300, 'physiotherapy'],
            ['Pack 10 séances', 'pack_10', 10, 180, 2500, 'physiotherapy'],
            ['Pack 20 séances', 'pack_20', 20, 365, 4500, 'physiotherapy'],
            ['Bloc 12 semaines', 'block_12w', 24, 84, 6000, 'physiotherapy'],
            ['Entraînement privé x10', 'private_training_10', 10, 180, 3000, 'physical_preparation'],
        ];
        foreach ($plans as [$name, $code, $sessions, $days, $price, $service]) {
            PackagePlan::query()->create([
                'name' => $name,
                'code' => $code,
                'service_id' => $services[$service]->id,
                'sessions_included' => $sessions,
                'validity_days' => $days,
                'price_mad' => $price,
            ]);
        }

        $youssef = $this->athlete('Youssef', 'Amrani', '0611111101', 'male', '2004-03-12', 'football', 'prospect', 'WAC', 'Reprise après entorse de cheville.', 'Entorse cheville droite en 2024.', 'Douleur résiduelle en appui.');
        $imane = $this->athlete('Imane', 'Berrada', '0611111102', 'female', '2006-07-02', 'athlétisme', 'amateur', null, 'Préparer le 400 m.', null, null);
        $adam = $this->athlete('Adam', 'Tahiri', '0611111103', 'male', '1998-11-20', 'basketball', 'professional', 'MAS', 'Maintenir la disponibilité en saison.', null, null);
        $lina = $this->athlete('Lina', 'Chraibi', '0611111104', 'female', '2002-01-15', 'tennis', 'amateur', null, 'Épaule sans douleur au service.', null, null);
        $mehdi = $this->athlete('Mehdi', 'Ouazzani', '0611111105', 'male', '2001-05-09', 'football', 'amateur', null, 'Revenir à l’entraînement collectif.', null, null);
        $salma = $this->athlete('Salma', 'Idrissi', '0611111106', 'female', '2005-09-28', 'natation', 'prospect', null, 'Épaule stable sur le crawl.', 'Tendinopathie coiffe.', null);

        $seller = app(PackageSeller::class);
        $pack10 = PackagePlan::query()->where('code', 'pack_10')->firstOrFail();
        $private = PackagePlan::query()->where('code', 'private_training_10')->firstOrFail();

        $sell = function (Athlete $athlete, PackagePlan $plan) use ($seller, $admin) {
            return $seller->sell([
                'athlete_id' => $athlete->id,
                'package_plan_id' => $plan->id,
                'price_paid_mad' => $plan->price_mad,
                'method' => 'cash',
                'paid_at' => CenterTime::now()->toIso8601String(),
            ], $admin);
        };

        $youssefPack = $sell($youssef, $pack10);
        $sell($adam, $private);
        $mehdiPack = $sell($mehdi, $pack10);
        $salmaPack = $sell($salma, $pack10);

        $scheduler = app(AppointmentScheduler::class);
        $morning = $this->upcomingMorning();
        $later = $this->nextOpenDay($morning->copy()->addDay());

        $scheduler->create([
            ...$this->slot($morning, 9, 0, 45),
            'athlete_id' => $youssef->id,
            'practitioner_id' => $sara->id,
            'resource_id' => $rooms['kinesio_room']->id,
            'notes' => 'Contrôle cheville.',
        ], $admin);

        $scheduler->create([
            ...$this->slot($morning, 10, 0, 45),
            'athlete_id' => $imane->id,
            'practitioner_id' => $omar->id,
            'resource_id' => $rooms['osteo_room']->id,
        ], $admin);

        $scheduler->create([
            ...$this->slot($morning, 11, 0, 30),
            'athlete_id' => $adam->id,
            'practitioner_id' => $sara->id,
            'resource_id' => $rooms['normatec']->id,
        ], $admin);

        $scheduler->create([
            ...$this->slot($later, 9, 0, 45),
            'athlete_id' => $lina->id,
            'practitioner_id' => $omar->id,
            'resource_id' => $rooms['osteo_room']->id,
        ], $admin);

        $noShow = $scheduler->create([
            ...$this->slot($this->pastOpenDay(6), 9, 0, 45),
            'athlete_id' => $lina->id,
            'practitioner_id' => $sara->id,
            'resource_id' => $rooms['kinesio_room']->id,
        ], $admin);
        $noShow->update(['status' => AppointmentStatus::NoShow]);

        $recorder = app(CareSessionRecorder::class);
        $record = function (Athlete $athlete, $package, Carbon $day) use ($recorder, $sara, $manual, $admin) {
            $recorder->record([
                'athlete_id' => $athlete->id,
                'practitioner_id' => $sara->id,
                'athlete_package_id' => $package->id,
                'technique_id' => $manual->id,
                'treated_area' => 'cheville droite',
                'vas_before' => 6,
                'vas_after' => 3,
                'notes' => 'Séance de démonstration.',
                'performed_at' => $this->slot($day, 10, 0, 45)['starts_at'],
            ], $admin);
        };

        $record($mehdi, $mehdiPack, $this->pastOpenDay(45));
        $record($mehdi, $mehdiPack, $this->pastOpenDay(10));
        $record($salma, $salmaPack, $this->pastOpenDay(45));

        Appointment::query()->whereKey($noShow->id)->update(['status' => AppointmentStatus::NoShow->value]);
    }

    private function user(string $name, string $email, string $role, ?string $specialty = null, ?string $color = null): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'locale' => 'fr',
            'is_active' => true,
        ]);
        $user->assignRole($role);

        if ($specialty !== null) {
            $user->practitionerProfile()->create([
                'specialty' => $specialty,
                'calendar_color' => $color ?? '#0f766e',
                'is_bookable' => true,
            ]);
        }

        return $user;
    }

    private function athlete(
        string $first,
        string $last,
        string $phone,
        string $gender,
        string $birth,
        string $sport,
        string $level,
        ?string $club,
        ?string $goal,
        ?string $history,
        ?string $injury,
    ): Athlete {
        return Athlete::query()->create([
            'first_name' => $first,
            'last_name' => $last,
            'phone' => $phone,
            'gender' => $gender,
            'birth_date' => $birth,
            'sport' => $sport,
            'level' => $level,
            'club' => $club,
            'goal' => $goal,
            'booking_source' => 'phone',
            'medical_history' => $history,
            'current_injury' => $injury,
            'weight_kg' => 72,
            'height_cm' => 178,
        ]);
    }

    private function upcomingMorning(): Carbon
    {
        return $this->nextOpenDay(CenterTime::now()->startOfDay());
    }

    private function nextOpenDay(Carbon $cursor): Carbon
    {
        $cursor = $cursor->copy()->timezone(CenterTime::timezone())->startOfDay();
        for ($i = 0; $i < 10; $i++) {
            $open = BusinessHourWindow::query()->where('weekday', $cursor->dayOfWeekIso)->exists();
            if ($open) {
                return $cursor->copy()->setTime(9, 0);
            }
            $cursor->addDay();
        }

        return $cursor;
    }

    private function pastOpenDay(int $daysAgo): Carbon
    {
        return $this->nextOpenDay(CenterTime::now()->subDays($daysAgo)->startOfDay());
    }

    /**
     * @return array{starts_at: string, ends_at: string}
     */
    private function slot(Carbon $day, int $hour, int $minute, int $duration): array
    {
        $start = $day->copy()->timezone(CenterTime::timezone())->setTime($hour, $minute);

        return [
            'starts_at' => $start->toIso8601String(),
            'ends_at' => $start->copy()->addMinutes($duration)->toIso8601String(),
        ];
    }
}
