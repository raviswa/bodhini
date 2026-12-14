<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\ProgramFeeKind;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramFeeTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveProgramFeeTemplate
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{
     *     name: string,
     *     fee_kind: ProgramFeeKind|string,
     *     amount_paise?: int,
     *     hourly_rate_paise?: int|null,
     *     included_minutes_per_day?: int|null,
     *     grace_minutes?: int,
     *     gst_rate_bps?: int|null,
     *     hsn_sac?: string|null,
     *     is_active?: bool,
     * }  $attributes
     *
     * @throws InvalidValueException
     */
    public function create(Program $program, array $attributes, User $actor): ProgramFeeTemplate
    {
        return DB::transaction(function () use ($program, $attributes, $actor): ProgramFeeTemplate {
            if ($program->school_id !== current_school_id()) {
                throw new InvalidValueException('This programme is not on this campus.');
            }

            $kind = $attributes['fee_kind'] instanceof ProgramFeeKind
                ? $attributes['fee_kind']
                : ProgramFeeKind::from((string) $attributes['fee_kind']);

            $this->refuseInvalidKindPayload($kind, $attributes);

            $template = ProgramFeeTemplate::query()->create([
                'school_id' => $program->school_id,
                'program_id' => $program->id,
                'name' => trim($attributes['name']),
                'fee_kind' => $kind,
                'amount_paise' => (int) ($attributes['amount_paise'] ?? 0),
                'sessions_per_pack' => $kind === ProgramFeeKind::SessionPack
                    ? (int) ($attributes['sessions_per_pack'] ?? 0)
                    : null,
                'term_bill_month' => $kind === ProgramFeeKind::Term
                    ? (int) ($attributes['term_bill_month'] ?? 0)
                    : null,
                'hourly_rate_paise' => $attributes['hourly_rate_paise'] ?? null,
                'included_minutes_per_day' => $attributes['included_minutes_per_day'] ?? null,
                'grace_minutes' => (int) ($attributes['grace_minutes'] ?? 0),
                'gst_rate_bps' => $attributes['gst_rate_bps'] ?? null,
                'hsn_sac' => isset($attributes['hsn_sac']) && $attributes['hsn_sac'] !== ''
                    ? trim((string) $attributes['hsn_sac'])
                    : null,
                'is_active' => $attributes['is_active'] ?? true,
            ]);

            $this->audit->record(AuditAction::ProgrammeFeeTemplateSaved, $template, ['created' => true], $actor);

            return $template;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidValueException
     */
    private function refuseInvalidKindPayload(ProgramFeeKind $kind, array $attributes): void
    {
        if ($kind === ProgramFeeKind::SessionPack) {
            if ((int) ($attributes['sessions_per_pack'] ?? 0) <= 0) {
                throw new InvalidValueException('Session pack templates need a positive session count.');
            }
        }

        if ($kind === ProgramFeeKind::Term) {
            $month = (int) ($attributes['term_bill_month'] ?? 0);
            if ($month < 1 || $month > 12) {
                throw new InvalidValueException('Term templates need a bill month between 1 and 12.');
            }
        }

        if ($kind === ProgramFeeKind::HourlyExtended) {
            if ((int) ($attributes['hourly_rate_paise'] ?? 0) <= 0) {
                throw new InvalidValueException('Extended-hours templates need an hourly rate in paise.');
            }

            return;
        }

        if ((int) ($attributes['amount_paise'] ?? 0) <= 0) {
            throw new InvalidValueException('This template needs a positive amount in paise.');
        }
    }
}
