<?php

namespace App\Livewire;

use App\Actions\Organization\SetOrganizationSubscription;
use App\Enums\SubscriptionStatus;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Organization;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Let the platform administrator move an organization between subscription states.
 */
class OrganizationSubscription extends Component
{
    use DispatchesStatusNotifications;

    #[Locked]
    public Organization $organization;

    public string $status = '';

    public string $trialEndsAt = '';

    public string $planCode = '';

    public string $maxCampuses = '';

    public string $maxChildren = '';

    public function mount(Organization $organization): void
    {
        Gate::authorize('manageSubscription', $organization);

        $this->organization = $organization;
        $this->status = $organization->subscription_status->value;
        $this->trialEndsAt = $organization->trial_ends_at?->toDateString() ?? '';
        $this->planCode = $organization->plan_code ?? '';
        $this->maxCampuses = $organization->max_campuses === null ? '' : (string) $organization->max_campuses;
        $this->maxChildren = $organization->max_children === null ? '' : (string) $organization->max_children;
    }

    public function save(SetOrganizationSubscription $setOrganizationSubscription): void
    {
        Gate::authorize('manageSubscription', $this->organization);

        $this->trialEndsAt = trim($this->trialEndsAt);
        $this->planCode = trim($this->planCode);
        $this->maxCampuses = trim($this->maxCampuses);
        $this->maxChildren = trim($this->maxChildren);

        $this->validate([
            'status' => ['required', Rule::enum(SubscriptionStatus::class)],
            'trialEndsAt' => [Rule::requiredIf($this->status === SubscriptionStatus::Trial->value), 'nullable', 'date'],
            'planCode' => ['nullable', 'string', 'max:50'],
            'maxCampuses' => ['nullable', 'integer', 'min:1'],
            'maxChildren' => ['nullable', 'integer', 'min:1'],
        ]);

        $organization = $setOrganizationSubscription->set(
            $this->organization,
            SubscriptionStatus::from($this->status),
            $this->trialEndsAt === '' ? null : $this->trialEndsAt,
            auth()->user(),
            [
                'plan_code' => $this->planCode === '' ? null : $this->planCode,
                'max_campuses' => $this->maxCampuses === '' ? null : (int) $this->maxCampuses,
                'max_children' => $this->maxChildren === '' ? null : (int) $this->maxChildren,
            ],
        );

        $this->organization = $organization;
        $this->status = $organization->subscription_status->value;
        $this->trialEndsAt = $organization->trial_ends_at?->toDateString() ?? '';
        $this->planCode = $organization->plan_code ?? '';
        $this->maxCampuses = $organization->max_campuses === null ? '' : (string) $organization->max_campuses;
        $this->maxChildren = $organization->max_children === null ? '' : (string) $organization->max_children;
        $this->notify("{$organization->name} is now {$organization->subscription_status->label()}.");
    }

    public function render(): View
    {
        return view('livewire.organization-subscription', [
            'statuses' => SubscriptionStatus::cases(),
        ]);
    }
}
