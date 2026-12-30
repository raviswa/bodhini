<?php

namespace App\Services\Inbox;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Enums\LeaveStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Enums\WhatsappHandoffStatus;
use App\Enums\WorkInboxKind as Kind;
use App\Models\AdmissionEnquiry;
use App\Models\AuditEvent;
use App\Models\OfficialDocumentRequest;
use App\Models\PortalRequest;
use App\Models\StaffLeaveRequest;
use App\Models\StaffProfile;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Models\WhatsappHandoffRequest;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Gather what is waiting for one person at the working school.
 *
 * Each request keeps its own status, so an item leaves the inbox as soon as
 * the request behind it is finished, wherever that happened.
 */
class WorkInbox
{
    public function __construct(private ManageOfficialDocumentRequest $documents) {}

    /**
     * The kinds of request this person handles here.
     *
     * @return array<int, Kind>
     */
    public function kindsFor(User $person): array
    {
        if (current_school_id() === null || $person->isPortalOnly()) {
            return [];
        }

        return array_values(array_filter(Kind::cases(), fn (Kind $kind): bool => $this->handles($person, $kind)));
    }

    public function mayOpen(User $person): bool
    {
        return $this->kindsFor($person) !== [];
    }

    /**
     * How many requests of each kind are waiting.
     *
     * @return array<string, int>
     */
    public function counts(User $person): array
    {
        $counts = [];

        foreach ($this->kindsFor($person) as $kind) {
            $counts[$kind->value] = $this->waiting($person, $kind)->count();
        }

        return $counts;
    }

    /**
     * The newest waiting requests.
     *
     * @return array<int, array{key: string, kind: Kind, title: string, detail: string, received: int, receivedLabel: string, url: string}>
     */
    public function items(User $person, ?Kind $only = null, int $perKind = 100): array
    {
        $items = [];

        foreach ($this->kindsFor($person) as $kind) {
            if ($only !== null && $only !== $kind) {
                continue;
            }

            $requests = $this->waiting($person, $kind)
                ->with($this->relationsOf($kind))
                ->latest('created_at')
                ->latest('id')
                ->limit($perKind)
                ->get();

            foreach ($requests as $request) {
                $created = $request->getAttribute('created_at');
                $created = $created instanceof CarbonInterface ? $created : null;

                $items[] = [
                    'key' => $kind->value.'-'.$request->getKey(),
                    ...$this->describe($request),
                    'received' => $created === null ? 0 : $created->getTimestamp(),
                    'receivedLabel' => (string) school_time($created)?->format('j M Y, g:i A'),
                ];
            }
        }

        usort($items, fn (array $a, array $b): int => $b['received'] <=> $a['received']);

        return $items;
    }

    public function kindOf(Model $request): Kind
    {
        return match (true) {
            $request instanceof OfficialDocumentRequest => Kind::Document,
            $request instanceof StudentGuardianLeaveRequest => Kind::GuardianLeave,
            $request instanceof StaffLeaveRequest => Kind::StaffLeave,
            $request instanceof PortalRequest => Kind::FamilyRequest,
            $request instanceof WhatsappHandoffRequest => Kind::WhatsappHandoff,
            $request instanceof AdmissionEnquiry => Kind::AdmissionEnquiry,
            default => throw new InvalidArgumentException($request::class.' has no place in the inbox.'),
        };
    }

    /**
     * @return array{kind: Kind, title: string, detail: string, url: string}
     */
    public function describe(Model $request): array
    {
        $kind = $this->kindOf($request);

        if ($request instanceof OfficialDocumentRequest) {
            return [
                'kind' => $kind,
                'title' => $request->template->label().' for '.$this->nameOf($request->subject),
                'detail' => 'Asked by '.$this->nameOf($request->requestedBy).(filled($request->purpose) ? ' · '.$request->purpose : ''),
                'url' => route('document-requests.show', $request),
            ];
        }

        if ($request instanceof StudentGuardianLeaveRequest) {
            return [
                'kind' => $kind,
                'title' => 'Absence request for '.$this->childOf($request->studentRecord),
                'detail' => $request->rangeLabel(),
                'url' => route('guardian-leave.index'),
            ];
        }

        if ($request instanceof StaffLeaveRequest) {
            return [
                'kind' => $kind,
                'title' => 'Leave request from '.$this->nameOf($request->staffProfile->user),
                'detail' => $request->type->label().' · '.Carbon::parse($request->starts_on)->format('j M Y').' – '.Carbon::parse($request->ends_on)->format('j M Y'),
                'url' => route('staff-leave.index', ['status' => LeaveStatus::Requested->value]),
            ];
        }

        if ($request instanceof PortalRequest) {
            return [
                'kind' => $kind,
                'title' => $request->type->label().' for '.$this->childOf($request->studentRecord),
                'detail' => Str::limit((string) $request->subject, 120),
                'url' => route('portal-requests.index', ['status' => $request->status->value]),
            ];
        }

        if ($request instanceof WhatsappHandoffRequest) {
            return [
                'kind' => $kind,
                'title' => $request->student_record_id === null
                    ? 'Someone asked to talk to a person'
                    : 'Family of '.$this->childOf($request->studentRecord).' asked to talk to a person',
                'detail' => 'WhatsApp',
                'url' => route('whatsapp-handoffs.index'),
            ];
        }

        /** @var AdmissionEnquiry $enquiry */
        $enquiry = $request;

        return [
            'kind' => $kind,
            'title' => ($enquiry->status === AdmissionEnquiryStatus::Application ? 'New admission application from ' : 'New admission enquiry from ').$enquiry->contact_name,
            'detail' => (filled($enquiry->child_name) ? 'For '.$enquiry->child_name.' · ' : '').$enquiry->source->label(),
            'url' => route('admissions.enquiries.index'),
        ];
    }

    /**
     * Which of the given requests of one kind are still waiting for this person.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    public function stillWaiting(User $person, Kind $kind, array $ids): array
    {
        if ($ids === [] || current_school_id() === null || $person->isPortalOnly() || !$this->handles($person, $kind)) {
            return [];
        }

        return array_values(array_map('intval', $this->waiting($person, $kind)->whereKey($ids)->pluck('id')->all()));
    }

    private function handles(User $person, Kind $kind): bool
    {
        if ($kind === Kind::Document) {
            return $this->documents->mayHandleAny($person);
        }

        if ($kind === Kind::GuardianLeave) {
            return $person->can('viewAny', StudentGuardianLeaveRequest::class);
        }

        if (!$person->canAny($kind->permissions())) {
            return false;
        }

        $page = $kind->pagePermission();

        if ($page !== null && !$person->can($page)) {
            return false;
        }

        return $kind !== Kind::StaffLeave || feature_enabled(Feature::StaffOperations);
    }

    /**
     * @return Builder
     */
    private function waiting(User $person, Kind $kind): Builder
    {
        return match ($kind) {
            Kind::Document => $this->documents->inbox($person)->pending(),
            Kind::GuardianLeave => StudentGuardianLeaveRequest::query()->inSchool()
                ->where('status', StudentGuardianLeaveStatus::Pending)
                ->when(!$person->can('manage guardian leave'), fn (Builder $query) => $query->where('assigned_teacher_id', $person->id)),
            Kind::StaffLeave => StaffLeaveRequest::query()->inSchool()
                ->where('status', LeaveStatus::Requested)
                ->whereNotIn('staff_profile_id', StaffProfile::query()->inSchool()->where('user_id', $person->id)->select('id')),
            Kind::FamilyRequest => PortalRequest::query()->inSchool()->open()->where('requested_by', '!=', $person->id),
            Kind::WhatsappHandoff => WhatsappHandoffRequest::query()->inSchool()->where('status', WhatsappHandoffStatus::Open),
            Kind::AdmissionEnquiry => $this->untouchedEnquiries()
                ->where(fn (Builder $query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $person->id)),
        };
    }

    /**
     * Enquiries nobody has moved on yet.
     *
     * The public application form starts at the application stage, so such an
     * application counts as new until somebody updates it.
     *
     * @return Builder
     */
    private function untouchedEnquiries(): Builder
    {
        $updated = AuditEvent::query()->inSchool()
            ->ofAction(AuditAction::AdmissionEnquiryAdvanced)
            ->where('subject_type', (new AdmissionEnquiry)->getMorphClass())
            ->whereNotNull('subject_id')
            ->select('subject_id');

        return AdmissionEnquiry::query()->inSchool()->where(fn (Builder $query) => $query
            ->where('status', AdmissionEnquiryStatus::Enquiry)
            ->orWhere(fn (Builder $applied) => $applied
                ->where('status', AdmissionEnquiryStatus::Application)
                ->where('source', AdmissionEnquirySource::Website)
                ->whereNotIn('id', $updated)));
    }

    /**
     * @return array<int, string>
     */
    private function relationsOf(Kind $kind): array
    {
        return match ($kind) {
            Kind::Document => ['subject', 'requestedBy'],
            Kind::StaffLeave => ['staffProfile.user'],
            Kind::AdmissionEnquiry => [],
            default => ['studentRecord.user'],
        };
    }

    private function childOf(?StudentRecord $enrollment): string
    {
        return $this->nameOf($enrollment?->user);
    }

    private function nameOf(?User $person): string
    {
        return $person === null ? 'a former member' : (string) $person->name;
    }
}
