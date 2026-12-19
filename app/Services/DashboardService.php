<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\AssessmentStatus;
use App\Enums\ConsultationRequestStatus;
use App\Enums\ReportStatus;
use App\Enums\SupportMessageStatus;
use App\Enums\UserType;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\Assessment;
use App\Models\Child;
use App\Models\Consultation;
use App\Models\ConsultationRequest;
use App\Models\Report;
use App\Models\SupportMessage;
use App\Models\User;
use App\Models\VisitorRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * «لوحة المعلومات»: the centre in one page. Each part comes back only for whoever may open its module, and null
 * otherwise. A consultant or a specialist without the "view all" permission sees their own consultations and
 * assessments only. Days and months are the centre's local ones; times come back in local time.
 */
class DashboardService
{
    private const DAYS = 14;

    private const MONTHS = 6;

    private CarbonImmutable $now;

    private string $tz;

    public function overview(User $user): array
    {
        $this->tz = config('booking.timezone');
        $this->now = CarbonImmutable::now($this->tz);

        return [
            'now' => $this->now->toIso8601String(),
            'consultations' => $this->consultations($user),
            'assessments' => $this->assessments($user),
            'children' => $user->can('children.index') ? $this->children() : null,
            'guardians' => $user->can('guardians.index') ? $this->guardians() : null,
            'reports' => $user->can('reports.index') ? $this->reports() : null,
            'support_messages' => $user->can('support_messages.index') ? $this->supportMessages() : null,
            'attention' => $this->attention($user),
        ];
    }

    // ───────── consultations ─────────

    /** "all" for whoever may see every consultation, "own" for a consultant, null for anyone else. */
    private function consultationScope(User $user): ?string
    {
        if ($user->can(ConsultationService::VIEW_ALL) || $user->can('appointments.index')) {
            return 'all';
        }

        return $user->is_consultant ? 'own' : null;
    }

    private function consultations(User $user): ?array
    {
        $scope = $this->consultationScope($user);
        if (! $scope) {
            return null;
        }
        $base = fn (): Builder => Appointment::query()->when($scope === 'own', fn ($q) => $q->where('consultant_id', $user->id));
        [$dayStart, $dayEnd] = $this->dayRange($this->now);

        $today = $base()->with(['child:id,guardian_id,first_name,gender', 'child.guardian:id,name', 'consultant:id,name'])
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->orderBy('starts_at')->get();
        $rows = $today->map(fn (Appointment $a) => $this->row('consultation', $a, $a->consultant?->name));

        [$from] = $this->dayRange($this->now->subDays(self::DAYS - 1));
        $recent = $base()->whereBetween('starts_at', [$from, $dayEnd])->get(['starts_at', 'status']);
        [$monthStart] = $this->dayRange($this->now->startOfMonth());

        return [
            'scope' => $scope,
            'today' => [
                'total' => $rows->count(),
                'by_status' => $today->countBy(fn ($a) => $a->status->value)->all(),
                'now' => $rows->where('running', true)->values(),
                'next' => $rows->where('running', false)->where('status', AppointmentStatus::Scheduled->value)
                    ->where('starts', '>', $this->now->toIso8601String())->values(),
            ],
            'days' => $this->days($recent, [
                'done' => [AppointmentStatus::Completed->value],
                'missed' => [AppointmentStatus::Missed->value],
                'cancelled' => [AppointmentStatus::Cancelled->value, AppointmentStatus::Postponed->value],
                'ahead' => [AppointmentStatus::Scheduled->value, AppointmentStatus::InProgress->value],
            ]),
            'upcoming' => $base()->where('status', AppointmentStatus::Scheduled->value)->where('starts_at', '>', now())->count(),
            'month' => $base()->where('status', AppointmentStatus::Completed->value)->where('starts_at', '>=', $monthStart)->count(),
            'unpaid' => $user->can('appointments.payment')
                ? $base()->where('status', AppointmentStatus::Completed->value)->where('fee', '>', 0)->whereNull('paid_at')->count()
                : null,
            'consultants' => $scope === 'all' ? $this->people(Appointment::class, 'consultant_id', $monthStart) : [],
        ];
    }

    // ───────── assessments ─────────

    private function assessmentScope(User $user): ?string
    {
        if ($user->can(AssessmentService::VIEW_ALL) || $user->can('assessments.update')) {
            return 'all';
        }

        return $user->is_specialist ? 'own' : null;
    }

    private function assessments(User $user): ?array
    {
        $scope = $this->assessmentScope($user);
        if (! $scope) {
            return null;
        }
        $base = fn (): Builder => Assessment::query()->when($scope === 'own', fn ($q) => $q->where('specialist_id', $user->id));
        [$dayStart, $dayEnd] = $this->dayRange($this->now);
        [$monthStart] = $this->dayRange($this->now->startOfMonth());

        $today = $base()->with(['child:id,guardian_id,first_name,gender', 'child.guardian:id,name', 'specialist:id,name'])
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->whereNotIn('status', [AssessmentStatus::Cancelled->value])
            ->orderBy('starts_at')->get();
        $open = $base()->whereIn('status', AssessmentStatus::open())->get(['status'])->countBy(fn ($a) => $a->status->value);

        return [
            'scope' => $scope,
            'today' => $today->map(fn (Assessment $a) => $this->row('assessment', $a, $a->specialist?->name))->values(),
            'open' => collect(AssessmentStatus::open())->mapWithKeys(fn ($s) => [$s => (int) ($open[$s] ?? 0)])->all(),
            'month' => $base()->whereIn('status', [AssessmentStatus::Completed->value, AssessmentStatus::Finished->value])
                ->where('closed_at', '>=', $monthStart)->count(),
            'waiting' => $user->can('assessments.create') ? $this->waitingCount() : null,
            'specialists' => $scope === 'all' ? $this->people(Assessment::class, 'specialist_id', $monthStart) : [],
        ];
    }

    /** Finished consultations that asked for an assessment none was booked for yet (as on the assessments page). */
    private function waitingCount(): int
    {
        return Consultation::query()
            ->whereNotNull('finished_at')
            ->where('needs_assessment', true)
            ->whereDoesntHave('assessments', fn ($q) => $q->where('status', '!=', AssessmentStatus::Cancelled->value))
            ->whereDoesntHave('child.assessments', fn ($q) => $q->whereIn('status', AssessmentStatus::open()))
            ->count();
    }

    // ───────── children, guardians, reports ─────────

    private function children(): array
    {
        [$monthStart] = $this->dayRange($this->now->startOfMonth());
        $children = Child::query()->get(['id', 'gender', 'date_of_birth', 'created_at']);
        $ages = ['0_2' => 0, '3_5' => 0, '6_8' => 0, '9_plus' => 0];
        foreach ($children as $child) {
            $years = (int) $child->date_of_birth->diffInYears($this->now);
            $ages[match (true) { $years < 3 => '0_2', $years < 6 => '3_5', $years < 9 => '6_8', default => '9_plus' }]++;
        }
        $genders = $children->countBy(fn ($c) => $c->gender->value);

        return [
            'total' => $children->count(),
            'new_month' => $children->where('created_at', '>=', $monthStart)->count(),
            'by_gender' => ['male' => (int) ($genders['male'] ?? 0), 'female' => (int) ($genders['female'] ?? 0)],
            'ages' => $ages,
            'months' => $this->months([
                'children' => $children->pluck('created_at'),
                'guardians' => User::query()->where('type', UserType::Parent->value)->pluck('created_at'),
            ]),
        ];
    }

    private function guardians(): array
    {
        [$monthStart] = $this->dayRange($this->now->startOfMonth());
        $parents = User::query()->where('type', UserType::Parent->value);

        return [
            'total' => (clone $parents)->count(),
            'new_month' => (clone $parents)->where('created_at', '>=', $monthStart)->count(),
        ];
    }

    /** Parents' messages: new (not opened), read (opened, no reply yet), replied, and this month's. */
    private function supportMessages(): array
    {
        $counts = SupportMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'new' => (int) ($counts[SupportMessageStatus::New->value] ?? 0),
            'read' => (int) ($counts[SupportMessageStatus::Read->value] ?? 0),
            'replied' => (int) ($counts[SupportMessageStatus::Replied->value] ?? 0),
            'month' => SupportMessage::query()->where('created_at', '>=', $this->now->startOfMonth()->utc())->count(),
        ];
    }

    private function reports(): array
    {
        [$monthStart] = $this->dayRange($this->now->startOfMonth());

        return [
            'draft' => Report::query()->where('status', ReportStatus::Draft->value)->count(),
            'final' => Report::query()->where('status', ReportStatus::Final->value)->count(),
            'month' => Report::query()->whereNotNull('finalized_at')->where('finalized_at', '>=', $monthStart)->count(),
        ];
    }

    // ───────── what waits ─────────

    /** What waits for a decision, each only for whoever may act on it. */
    private function attention(User $user): array
    {
        $items = [];
        if ($user->can('consultation_requests.index')) {
            $items[] = ['key' => 'consultation_requests', 'count' => ConsultationRequest::query()->where('status', ConsultationRequestStatus::Pending->value)->count()];
        }
        if ($user->can('appointment_requests.index')) {
            $items[] = ['key' => 'appointment_requests', 'count' => AppointmentRequest::query()->where('status', AppointmentRequest::PENDING)->count()];
        }
        if ($user->can('assessments.create')) {
            $items[] = ['key' => 'assessments_waiting', 'count' => $this->waitingCount()];
        }
        if ($user->can('visitor_requests.index')) {
            $items[] = ['key' => 'visitor_requests', 'count' => VisitorRequest::query()->whereNull('contacted_at')->count()];
        }
        if ($user->can('support_messages.index')) {
            $items[] = ['key' => 'support_messages', 'count' => SupportMessage::query()->where('status', '!=', SupportMessageStatus::Replied->value)->count()];
        }
        if ($user->can('reports.update')) {
            $items[] = ['key' => 'reports_draft', 'count' => Report::query()->where('status', ReportStatus::Draft->value)->count()];
        }
        if ($user->can('appointments.payment')) {
            $items[] = ['key' => 'unpaid', 'count' => Appointment::query()->where('status', AppointmentStatus::Completed->value)
                ->where('fee', '>', 0)->whereNull('paid_at')->count()];
        }
        // The consultant's own consultations whose time passed and that are still open.
        if ($user->is_consultant) {
            $items[] = ['key' => 'my_unfinished', 'count' => Appointment::query()->where('consultant_id', $user->id)
                ->where('status', AppointmentStatus::InProgress->value)->where('ends_at', '<', now())->count()];
        }
        if ($user->is_specialist) {
            $items[] = ['key' => 'my_incomplete', 'count' => Assessment::query()->where('specialist_id', $user->id)
                ->where('status', AssessmentStatus::Incomplete->value)->count()];
        }

        return $items;
    }

    // ───────── helpers ─────────

    /** A local day as UTC bounds. */
    private function dayRange(CarbonImmutable $day): array
    {
        $local = $day->setTimezone($this->tz);

        return [$local->startOfDay()->utc(), $local->endOfDay()->utc()];
    }

    private function row(string $kind, Appointment|Assessment $item, ?string $person): array
    {
        $start = $item->localStart();
        $end = $item->localEnd();

        return [
            'kind' => $kind,
            'id' => $item->id,
            'reference' => $item->reference,
            'time' => $start->format('H:i'),
            'end_time' => $end->format('H:i'),
            'starts' => $start->toIso8601String(),
            'status' => $item->status->value,
            'running' => $item->status->value === 'in_progress' || ($this->now->between($start, $end) && $item->status->value === 'scheduled'),
            'child' => $item->child ? ['id' => $item->child->id, 'full_name' => $item->child->fullName(), 'gender' => $item->child->gender->value] : null,
            'person' => $person,
        ];
    }

    /** Counts per local day for the last DAYS days, by status group. */
    private function days($rows, array $groups): array
    {
        $out = [];
        for ($i = self::DAYS - 1; $i >= 0; $i--) {
            $date = $this->now->subDays($i)->format('Y-m-d');
            $out[$date] = ['date' => $date] + array_fill_keys(array_keys($groups), 0);
        }
        foreach ($rows as $row) {
            $date = $row->starts_at->setTimezone($this->tz)->format('Y-m-d');
            foreach ($groups as $key => $statuses) {
                if (isset($out[$date]) && in_array($row->status->value, $statuses, true)) {
                    $out[$date][$key]++;
                }
            }
        }

        return array_values($out);
    }

    /** New records per local month for the last MONTHS months. */
    private function months(array $series): array
    {
        $out = [];
        for ($i = self::MONTHS - 1; $i >= 0; $i--) {
            $month = $this->now->startOfMonth()->subMonths($i)->format('Y-m');
            $out[$month] = ['month' => $month] + array_fill_keys(array_keys($series), 0);
        }
        foreach ($series as $key => $dates) {
            foreach ($dates as $date) {
                $month = $date ? CarbonImmutable::parse($date)->setTimezone($this->tz)->format('Y-m') : null;
                if ($month && isset($out[$month])) {
                    $out[$month][$key]++;
                }
            }
        }

        return array_values($out);
    }

    /** This month's busiest consultants or specialists: done of all their non-cancelled bookings. */
    private function people(string $model, string $column, CarbonImmutable $monthStart): array
    {
        $doneStatuses = $model === Appointment::class
            ? [AppointmentStatus::Completed->value]
            : [AssessmentStatus::Completed->value, AssessmentStatus::Finished->value, AssessmentStatus::Incomplete->value];
        $rows = $model::query()->with(substr($column, 0, -3).':id,name')
            ->where('starts_at', '>=', $monthStart)
            ->where('status', '!=', 'cancelled')
            ->get([$column, 'status']);

        return $rows->groupBy($column)->map(fn ($group) => [
            'name' => $group->first()->{substr($column, 0, -3)}?->name ?? '—',
            'total' => $group->count(),
            'done' => $group->filter(fn ($r) => in_array($r->status->value, $doneStatuses, true))->count(),
        ])->sortByDesc('total')->take(5)->values()->all();
    }
}
