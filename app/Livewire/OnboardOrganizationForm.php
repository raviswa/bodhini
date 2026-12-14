<?php

namespace App\Livewire;

use App\Actions\Organization\OnboardOrganization;
use App\Models\Organization;
use App\Services\Location\LocationCatalog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Open a customer organization with its first campus and administrator.
 */
class OnboardOrganizationForm extends Component
{
    public string $name = '';

    public string $code = '';

    public string $address = '';

    public string $email = '';

    public string $phone = '';

    public string $campusName = '';

    public string $campusInitials = '';

    public string $campusPhone = '';

    public string $campusEmail = '';

    public string $campusAddress = '';

    public string $campusCountry = '';

    public string $campusState = '';

    public string $campusCity = '';

    public string $campusPostalCode = '';

    public string $adminName = '';

    public string $adminEmail = '';

    public string $trialEndsAt = '';

    public function mount(): void
    {
        Gate::authorize('create', Organization::class);

        $this->trialEndsAt = now()->addDays(14)->toDateString();
    }

    public function save(OnboardOrganization $onboardOrganization): void
    {
        Gate::authorize('create', Organization::class);

        foreach ([
            'name', 'code', 'address', 'email', 'phone',
            'campusName', 'campusInitials', 'campusPhone', 'campusEmail',
            'campusAddress', 'campusCountry', 'campusState', 'campusCity', 'campusPostalCode',
            'adminName', 'adminEmail', 'trialEndsAt',
        ] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('organizations', 'code')],
            'address' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'campusName' => ['required', 'string', 'max:255'],
            'campusInitials' => ['nullable', 'string', 'max:10'],
            'campusPhone' => ['nullable', 'string', 'min:5', 'max:255', 'regex:/^([0-9\s\-\+\(\)]*)$/'],
            'campusEmail' => ['nullable', 'email', 'max:255'],
            'campusAddress' => ['required', 'string', 'min:8', 'max:255'],
            'campusCountry' => ['required', 'string', 'max:100'],
            'campusState' => ['required', 'string', 'max:100'],
            'campusCity' => ['required', 'string', 'max:100'],
            'campusPostalCode' => ['required', 'string', 'max:30'],
            'adminName' => ['required', 'string', 'max:100'],
            'adminEmail' => ['required', 'email', 'max:100', Rule::unique('users', 'email')],
            'trialEndsAt' => ['required', 'date'],
        ], [
            'code.unique' => 'Another organization already uses this code.',
            'campusPhone.regex' => 'Use only digits, spaces, and the signs + - ( ) in the phone number.',
            'adminEmail.unique' => 'An account with this email already exists.',
        ]);

        $blank = static fn (string $value): ?string => $value === '' ? null : $value;

        $result = $onboardOrganization->onboard([
            'name' => $this->name,
            'code' => $blank($this->code),
            'address' => $blank($this->address),
            'email' => $blank($this->email),
            'phone' => $blank($this->phone),
            'trial_ends_at' => $this->trialEndsAt,
            'campus_name' => $this->campusName,
            'campus_address' => $this->campusAddress,
            'campus_country' => $this->campusCountry,
            'campus_state' => $this->campusState,
            'campus_city' => $this->campusCity,
            'campus_postal_code' => $this->campusPostalCode,
            'campus_initials' => $blank($this->campusInitials),
            'campus_email' => $blank($this->campusEmail),
            'campus_phone' => $blank($this->campusPhone),
            'admin_name' => $this->adminName,
            'admin_email' => $this->adminEmail,
        ], auth()->user());

        session()->flash('success', "{$result['organization']->name} is on a trial. An invitation was sent to {$result['admin']->email}.");
        $this->redirectRoute('organizations.show', $result['organization']);
    }

    public function render(LocationCatalog $locations): View
    {
        return view('livewire.onboard-organization-form', [
            'countries' => $locations->countries(),
        ]);
    }
}
