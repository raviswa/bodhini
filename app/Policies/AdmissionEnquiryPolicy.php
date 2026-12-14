<?php

namespace App\Policies;

use App\Models\AdmissionEnquiry;
use App\Models\User;

class AdmissionEnquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('read admission enquiries');
    }

    public function view(User $user, AdmissionEnquiry $admissionEnquiry): bool
    {
        return $user->can('read admission enquiries')
            && (int) $admissionEnquiry->school_id === current_school_id();
    }

    public function create(User $user): bool
    {
        return $user->can('manage admission enquiries');
    }

    public function update(User $user, AdmissionEnquiry $admissionEnquiry): bool
    {
        return $user->can('manage admission enquiries')
            && (int) $admissionEnquiry->school_id === current_school_id();
    }
}
