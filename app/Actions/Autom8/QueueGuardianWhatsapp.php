<?php

namespace App\Actions\Autom8;

use App\Exceptions\Autom8SendBlockedException;
use App\Models\Autom8OutboxEvent;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8MarketingConsentChecker;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tell each linked guardian of a child about a campus event on WhatsApp.
 *
 * A missing channel or a blocked send is not an error. The campus record stands.
 */
class QueueGuardianWhatsapp
{
    public function __construct(
        private TenantWhatsappChannelResolver $channels,
        private EnqueueAutom8PartnerEvent $enqueue,
        private ParentApiPhone $phones,
        private Autom8MarketingConsentChecker $consent,
    ) {}

    /**
     * @param  array<string, string>  $variables
     * @param  list<User>|null  $guardians
     * @return list<Autom8OutboxEvent>
     */
    public function queue(
        StudentRecord $enrollment,
        string $slug,
        array $variables,
        string $idempotencySeed,
        ?array $guardians = null,
    ): array {
        $enrollment->loadMissing('user');
        $school = School::query()->with('organization')->find($enrollment->school_id);

        if ($school?->organization === null) {
            return [];
        }

        $channel = $this->channels->forCampus($school->organization, $school);

        if ($channel === null) {
            return [];
        }

        $sent = [];

        foreach ($guardians ?? $this->guardians($enrollment) as $guardian) {
            $recipient = $this->phones->normalize((string) $guardian->phone);

            if ($recipient === '' || $this->consent->isOptedOut((int) $school->organization_id, $recipient)) {
                continue;
            }

            $payload = array_merge([
                'guardian_name' => $this->text((string) $guardian->name, 'Guardian'),
                'child_first_name' => $this->text((string) str($enrollment->user->name ?? 'Child')->before(' '), 'Child'),
                'campus_name' => $this->text((string) $school->name, 'Campus'),
            ], $variables);

            foreach ($payload as $key => $value) {
                $payload[$key] = $this->text((string) $value, '-');
            }

            try {
                $sent[] = $this->enqueue->enqueue(
                    $channel,
                    $slug,
                    'en',
                    $recipient,
                    TenantWhatsappChannel::campusKeyForSchool($school),
                    $payload,
                    strtoupper(substr(hash('sha256', $slug.':'.$idempotencySeed.':'.$guardian->id), 0, 26)),
                );
            } catch (Autom8SendBlockedException $exception) {
                Log::info('Guardian WhatsApp not sent.', [
                    'student_record_id' => $enrollment->id,
                    'guardian_user_id' => $guardian->id,
                    'slug' => $slug,
                    'reason' => $exception->getMessage(),
                ]);
            } catch (Throwable $exception) {
                Log::warning('Guardian WhatsApp could not be queued.', [
                    'student_record_id' => $enrollment->id,
                    'guardian_user_id' => $guardian->id,
                    'slug' => $slug,
                    'reason' => $exception->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * @return list<User>
     */
    public function guardians(StudentRecord $enrollment): array
    {
        if ($enrollment->user_id === null) {
            return [];
        }

        $parentRecordIds = DB::table('parent_record_user')
            ->where('user_id', $enrollment->user_id)
            ->pluck('parent_record_id');

        return User::query()
            ->whereIn('id', DB::table('parent_records')->whereIn('id', $parentRecordIds)->pluck('user_id'))
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('id')
            ->get()
            ->all();
    }

    private function text(string $value, string $fallback): string
    {
        $value = trim($value);

        if ($value === '') {
            return $fallback;
        }

        return mb_substr($value, 0, 1000);
    }
}
