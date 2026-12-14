<?php

namespace App\Actions\Identity;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\AuthorisedPickup;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteAuthorisedPickup
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @throws InvalidValueException
     */
    public function delete(AuthorisedPickup $pickup, User $actor): void
    {
        DB::transaction(function () use ($pickup, $actor): void {
            $pickup = AuthorisedPickup::query()->lockForUpdate()->findOrFail($pickup->getKey());

            if ($pickup->school_id !== current_school_id()) {
                throw new InvalidValueException('This pickup person does not belong to this school.');
            }

            $this->audit->record(AuditAction::AuthorisedPickupChanged, $pickup, ['deleted' => true], $actor);

            $pickup->delete();
        });
    }
}
