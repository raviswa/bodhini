<?php

namespace App\Services\Portal;

use App\Enums\NoticeStatus;
use App\Enums\PortalArea;
use App\Models\FeeInvoice;
use App\Models\NoticeRecipient;
use App\Models\ResultSnapshot;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\Timetable;
use App\Models\User;
use App\Services\Attendance\AttendanceSummary;
use App\Services\Finance\StudentLedger;
use App\Services\Timetable\PersonalWeek;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Collect enrollment-scoped data for family portal readers.
 */
class PortalSummary
{
    public function __construct(
        private PortalAccess $access,
        private AttendanceSummary $attendance,
        private StudentLedger $ledger,
        private PersonalWeek $week,
    ) {}

    /**
     * Get the newest published result of each course offering.
     *
     * @return Collection<int, ResultSnapshot>
     */
    public function results(StudentRecord $enrollment, ?int $academicYearId = null, ?int $academicPeriodId = null): Collection
    {
        if (!$this->access->areaIsOpen(PortalArea::Results, $enrollment->school_id)) {
            return collect();
        }

        return ResultSnapshot::query()
            ->where('student_record_id', $enrollment->id)
            ->approved()
            ->when($academicYearId !== null, fn ($query) => $query->whereHas('courseOffering', fn ($query) => $query->where('academic_year_id', $academicYearId)))
            ->when($academicPeriodId !== null, fn ($query) => $query->whereHas('courseOffering', fn ($query) => $query->where('academic_period_id', $academicPeriodId)))
            ->with('courseOffering.subject')
            ->get()
            ->groupBy('course_offering_id')
            ->map(fn (Collection $rows): ResultSnapshot => $rows->sortByDesc('revision')->first())
            ->values();
    }

    /**
     * Count what the registers say.
     *
     * @return array{present: int, absent: int, late: int, excused: int, recorded: int, rate: float|null}|null
     */
    public function attendance(StudentRecord $enrollment, mixed $from = null, mixed $to = null): ?array
    {
        if (!$this->access->areaIsOpen(PortalArea::Attendance, $enrollment->school_id)) {
            return null;
        }

        return $this->attendance->forStudent($enrollment, $from, $to);
    }

    /**
     * Get the published timetables that make up the student's week.
     *
     * That is their home group's timetable, the timetables of the subjects
     * they take that meet at their own times, and the schoolwide ones. Only
     * timetables of the student's own campus count.
     *
     * @return EloquentCollection<int, Timetable>
     */
    public function timetables(StudentRecord $enrollment): EloquentCollection
    {
        if (!$this->access->areaIsOpen(PortalArea::Timetable, $enrollment->school_id)) {
            return new EloquentCollection;
        }

        return $this->week->timetablesOfLearner($enrollment);
    }

    /**
     * Get the notices sent to the student, and to the guardian reading them.
     *
     * @return Collection<int, NoticeRecipient>
     */
    public function notices(StudentRecord $enrollment, ?User $reader = null): Collection
    {
        if (!$this->access->areaIsOpen(PortalArea::Notices, $enrollment->school_id)) {
            return collect();
        }

        // The learner keeps notices from earlier campuses. A guardian also sees
        // what this campus sent to them, so the family has one notices page.
        $readsAsGuardian = $reader !== null && $reader->id !== $enrollment->user_id;

        return NoticeRecipient::query()
            ->whereHas('notice', fn ($query) => $query->where('status', NoticeStatus::Published))
            ->where(fn ($query) => $query
                ->where('user_id', $enrollment->user_id)
                ->when($readsAsGuardian, fn ($query) => $query->orWhere(fn ($query) => $query
                    ->where('user_id', $reader->id)
                    ->whereRelation('notice', 'school_id', $enrollment->school_id))))
            ->with('notice')
            ->orderByDesc('id')
            ->get()
            ->unique('notice_id')
            ->values();
    }

    /**
     * Get the invoices and what the student owes.
     *
     * A campus with its own books keeps what a learner owed it after they
     * moved on, so the family sees those debts beside the current campus.
     *
     * @return array{invoices: Collection<int, FeeInvoice>, balance: float, unapplied_credit: float, elsewhere: Collection<int, array{school: School, balance: float}>}|null
     */
    public function invoices(StudentRecord $enrollment): ?array
    {
        if (!$this->access->areaIsOpen(PortalArea::Invoices, $enrollment->school_id)) {
            return null;
        }

        return [
            'invoices' => FeeInvoice::query()
                ->ofSchool($enrollment->school_id)
                ->where('student_record_id', $enrollment->id)
                ->with(['feeInvoiceRecords', 'allocations'])
                ->orderByDesc('id')
                ->get(),
            'balance' => $this->ledger->balance($enrollment),
            'unapplied_credit' => $this->ledger->unappliedCredit($enrollment),
            'elsewhere' => $this->ledger->balancesByCampus($enrollment)
                ->reject(fn (array $row): bool => $row['school']->id === $enrollment->school_id)
                ->values(),
        ];
    }
}
