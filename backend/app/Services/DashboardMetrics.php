<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Athlete;
use App\Models\BusinessHourWindow;
use App\Models\CareSession;
use App\Models\Payment;
use App\Models\Resource;
use App\Models\User;
use App\Support\CenterTime;
use Illuminate\Support\Carbon;

class DashboardMetrics
{
    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $todayStart = CenterTime::now()->startOfDay()->utc();
        $todayEnd = CenterTime::now()->endOfDay()->utc();
        $monthStart = CenterTime::now()->startOfMonth()->utc();
        $monthEnd = CenterTime::now()->endOfMonth()->utc();
        $recentStart = CenterTime::now()->subDays(30)->utc();
        $cohortStart = CenterTime::now()->subDays(60)->utc();

        $todayAppointments = Appointment::query()
            ->with(['athlete', 'practitioner.practitionerProfile', 'resource'])
            ->where('starts_at', '>=', $todayStart)
            ->where('starts_at', '<=', $todayEnd)
            ->orderBy('starts_at')
            ->get();

        $considered = Appointment::query()
            ->where('starts_at', '>=', $recentStart)
            ->where('status', '!=', AppointmentStatus::Cancelled->value);
        $consideredCount = (clone $considered)->count();
        $noShowCount = (clone $considered)->where('status', AppointmentStatus::NoShow->value)->count();

        $cohortIds = CareSession::query()
            ->where('performed_at', '>=', $cohortStart)
            ->where('performed_at', '<', $recentStart)
            ->distinct()
            ->pluck('athlete_id');

        $retained = $cohortIds->isEmpty()
            ? 0
            : CareSession::query()
                ->whereIn('athlete_id', $cohortIds)
                ->where('performed_at', '>=', $recentStart)
                ->distinct()
                ->count('athlete_id');

        $payload = [
            'today_count' => $todayAppointments->where('status', '!=', AppointmentStatus::Cancelled)->count(),
            'today_appointments' => $todayAppointments,
            'month_sessions_count' => CareSession::query()
                ->whereBetween('performed_at', [$monthStart, $monthEnd])
                ->count(),
            'no_show_rate' => $consideredCount === 0 ? null : round($noShowCount / $consideredCount, 4),
            'occupancy' => $this->occupancy($todayStart, $todayEnd),
            'new_athletes_count' => Athlete::query()
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count(),
            'retention_rate' => $cohortIds->isEmpty() ? null : round($retained / $cohortIds->count(), 4),
        ];

        if ($user->can('dashboard.view_revenue')) {
            $payments = Payment::query()
                ->with('service')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->get();

            $payload['revenue'] = [
                'total' => round((float) $payments->sum('amount_mad'), 2),
                'by_service' => $payments
                    ->groupBy('service_id')
                    ->map(fn ($rows) => [
                        'service_id' => $rows->first()->service_id,
                        'name' => $rows->first()->service?->name,
                        'total' => round((float) $rows->sum('amount_mad'), 2),
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return $payload;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function occupancy(Carbon $todayStart, Carbon $todayEnd): array
    {
        $weekday = CenterTime::now()->dayOfWeekIso;
        $openMinutes = BusinessHourWindow::query()
            ->where('weekday', $weekday)
            ->get()
            ->sum(function (BusinessHourWindow $window) {
                $open = CenterTime::parse(CenterTime::today().' '.$window->opens_at);
                $close = CenterTime::parse(CenterTime::today().' '.$window->closes_at);

                return max(0, ($close->getTimestamp() - $open->getTimestamp()) / 60);
            });

        return Resource::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Resource $resource) use ($todayStart, $todayEnd, $openMinutes) {
                $booked = Appointment::query()
                    ->where('resource_id', $resource->id)
                    ->where('status', '!=', AppointmentStatus::Cancelled->value)
                    ->where('starts_at', '<', $todayEnd)
                    ->where('ends_at', '>', $todayStart)
                    ->get()
                    ->sum(fn (Appointment $appointment) => max(
                        0,
                        ($appointment->ends_at->getTimestamp() - $appointment->starts_at->getTimestamp()) / 60,
                    ));

                return [
                    'resource_id' => $resource->id,
                    'name' => $resource->name,
                    'color' => $resource->color,
                    'booked_minutes' => (int) round($booked),
                    'open_minutes' => (int) round($openMinutes),
                    'rate' => $openMinutes > 0 ? round($booked / $openMinutes, 4) : null,
                ];
            })
            ->all();
    }
}
