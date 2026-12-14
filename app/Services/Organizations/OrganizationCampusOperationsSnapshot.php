<?php

namespace App\Services\Organizations;

use App\Enums\AttendanceEventType;
use App\Models\AdmissionEnquiry;
use App\Models\AttendanceEvent;
use App\Models\School;
use App\Models\StudentFeeLedgerEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Aggregate campus operational metrics for chain dashboards.
 *
 * @phpstan-type CampusMetric array{
 *     school_id: int,
 *     open_enquiries: int,
 *     students_with_fee_due: int,
 *     fee_due_paise: int,
 *     check_ins_today: int,
 * }
 */
class OrganizationCampusOperationsSnapshot
{
    /**
     * @param  Collection<int, School>  $campuses
     * @return array<int, CampusMetric>
     */
    public function forCampuses(Collection $campuses, ?Carbon $day = null): array
    {
        $schoolIds = $campuses->modelKeys();

        if ($schoolIds === []) {
            return [];
        }

        $day = ($day ?? now())->startOfDay();
        $dayEnd = $day->copy()->endOfDay();

        $openEnquiries = AdmissionEnquiry::query()
            ->whereIn('school_id', $schoolIds)
            ->open()
            ->selectRaw('school_id, COUNT(*) as aggregate')
            ->groupBy('school_id')
            ->pluck('aggregate', 'school_id');

        $checkInsToday = AttendanceEvent::query()
            ->whereIn('school_id', $schoolIds)
            ->where('event_type', AttendanceEventType::CheckIn)
            ->whereBetween('recorded_at', [$day, $dayEnd])
            ->selectRaw('school_id, COUNT(DISTINCT subject_id) as aggregate')
            ->groupBy('school_id')
            ->pluck('aggregate', 'school_id');

        $feeTotals = $this->feeDueTotalsBySchool($schoolIds);

        $metrics = [];

        foreach ($schoolIds as $schoolId) {
            $fee = $feeTotals[$schoolId] ?? ['students' => 0, 'paise' => 0];

            $metrics[$schoolId] = [
                'school_id' => (int) $schoolId,
                'open_enquiries' => (int) ($openEnquiries[$schoolId] ?? 0),
                'students_with_fee_due' => (int) $fee['students'],
                'fee_due_paise' => (int) $fee['paise'],
                'check_ins_today' => (int) ($checkInsToday[$schoolId] ?? 0),
            ];
        }

        return $metrics;
    }

    /**
     * @param  list<int>  $schoolIds
     * @return array<int, array{students: int, paise: int}>
     */
    private function feeDueTotalsBySchool(array $schoolIds): array
    {
        $entries = StudentFeeLedgerEntry::query()
            ->whereIn('school_id', $schoolIds)
            ->get(['school_id', 'student_record_id', 'entry_type', 'amount_paise', 'context']);

        $balances = [];

        foreach ($entries as $entry) {
            $key = $entry->school_id.':'.$entry->student_record_id;
            $balances[$key] = ($balances[$key] ?? 0) + $entry->signedAmountPaise();
        }

        $bySchool = [];

        foreach ($balances as $key => $paise) {
            if ($paise <= 0) {
                continue;
            }

            [$schoolId] = explode(':', $key, 2);
            $schoolId = (int) $schoolId;

            $bySchool[$schoolId] ??= ['students' => 0, 'paise' => 0];
            $bySchool[$schoolId]['students']++;
            $bySchool[$schoolId]['paise'] += $paise;
        }

        return $bySchool;
    }
}
