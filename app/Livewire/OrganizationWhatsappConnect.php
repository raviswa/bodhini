<?php

namespace App\Livewire;

use App\Actions\Autom8\BeginAutom8WhatsappConnect;
use App\Actions\Autom8\ClaimAutom8WhatsappConnect;
use App\Actions\Autom8\EnsureTenantWhatsappChannel;
use App\Actions\Autom8\LaunchAutom8MarketingSession;
use App\Actions\Autom8\SyncAutom8MarketingAudience;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Autom8ConnectSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;

class OrganizationWhatsappConnect extends Component
{
    use DispatchesStatusNotifications;

    public Organization $organization;

    /** 'org' or a campus school id */
    public string $sender_scope = 'org';

    public ?int $active_connect_session_id = null;

    public function mount(Organization $organization): void
    {
        $this->organization = $organization;
        $this->authorize('view', $organization);
    }

    public function render(EnsureTenantWhatsappChannel $ensureChannel): View
    {
        $campuses = $this->organization->schools()->orderBy('name')->get(['id', 'name', 'public_id']);
        $orgChannel = $ensureChannel->forOrganizationDefault($this->organization);
        $activeSession = $this->activeConnectSession();

        return view('livewire.organization-whatsapp-connect', [
            'campuses' => $campuses,
            'orgChannel' => $orgChannel,
            'campusChannels' => TenantWhatsappChannel::query()
                ->where('organization_id', $this->organization->id)
                ->where('campus_key', '!=', TenantWhatsappChannel::ORG_CAMPUS_KEY)
                ->get()
                ->keyBy('school_id'),
            'activeSession' => $activeSession,
            'selectedChannel' => $this->selectedChannel($ensureChannel),
        ]);
    }

    public function startConnect(BeginAutom8WhatsappConnect $begin): void
    {
        $channel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($this->organization);

        if ($this->sender_scope !== 'org') {
            $campus = School::query()
                ->where('organization_id', $this->organization->id)
                ->findOrFail((int) $this->sender_scope);
            $channel = app(EnsureTenantWhatsappChannel::class)->forCampus($campus);
        }

        Gate::authorize('connect', $channel);

        try {
            $session = $this->sender_scope === 'org'
                ? $begin->beginOrgDefault($this->organization, auth()->user())
                : $begin->beginForCampus(
                    $this->organization,
                    School::query()->where('organization_id', $this->organization->id)->findOrFail((int) $this->sender_scope),
                    auth()->user(),
                );
        } catch (InvalidArgumentException $exception) {
            $this->addError('connect', $exception->getMessage());

            return;
        }

        $this->active_connect_session_id = $session->id;
        $this->dispatch('open-autom8-connect', url: $session->connect_url);
        $this->notify('WhatsApp setup opened in a new tab. Return here when Meta finishes.');
    }

    public function claimCredentials(ClaimAutom8WhatsappConnect $claim): void
    {
        $session = $this->activeConnectSession();

        if ($session === null) {
            $this->addError('connect', 'No active connection to finish.');

            return;
        }

        Gate::authorize('connect', $session->channel);

        try {
            $claim->claim($session, auth()->user());
        } catch (InvalidArgumentException $exception) {
            $this->addError('connect', $exception->getMessage());

            return;
        }

        $this->active_connect_session_id = null;
        $this->notify('School WhatsApp is connected.');
    }

    public function syncMarketingAudience(SyncAutom8MarketingAudience $sync): void
    {
        [$channel, $school] = $this->marketingContext();

        Gate::authorize('sendBroadcasts', $channel);

        try {
            $audience = $sync->sync($this->organization, $channel, $school);
        } catch (InvalidArgumentException $exception) {
            $this->addError('marketing', $exception->getMessage());

            return;
        }

        $this->notify("Synced {$audience->last_contact_count} marketing-opted-in guardians.");
    }

    public function launchMarketing(LaunchAutom8MarketingSession $launch): void
    {
        [$channel, $school] = $this->marketingContext();

        Gate::authorize('sendBroadcasts', $channel);

        try {
            $session = $launch->launch($this->organization, $channel, $school, auth()->user());
        } catch (InvalidArgumentException $exception) {
            $this->addError('marketing', $exception->getMessage());

            return;
        }

        $this->dispatch('open-autom8-marketing', url: $session->marketingUrl);
        $this->notify('Marketing console opened in a new tab (desktop only).');
    }

    /**
     * @return array{0: TenantWhatsappChannel, 1: School}
     */
    private function marketingContext(): array
    {
        $channel = $this->selectedChannel(app(EnsureTenantWhatsappChannel::class));
        $school = $this->resolveSchoolForMarketing();

        return [$channel, $school];
    }

    private function resolveSchoolForMarketing(): School
    {
        if ($this->sender_scope !== 'org') {
            return School::query()
                ->where('organization_id', $this->organization->id)
                ->findOrFail((int) $this->sender_scope);
        }

        return $this->organization->schools()->orderBy('name')->firstOrFail();
    }

    private function activeConnectSession(): ?Autom8ConnectSession
    {
        if ($this->active_connect_session_id === null) {
            return Autom8ConnectSession::query()
                ->where('organization_id', $this->organization->id)
                ->where('admin_user_id', auth()->id())
                ->whereNull('claimed_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();
        }

        return Autom8ConnectSession::query()
            ->whereKey($this->active_connect_session_id)
            ->where('admin_user_id', auth()->id())
            ->first();
    }

    private function selectedChannel(EnsureTenantWhatsappChannel $ensureChannel): TenantWhatsappChannel
    {
        if ($this->sender_scope === 'org') {
            return $ensureChannel->forOrganizationDefault($this->organization);
        }

        $campus = School::query()
            ->where('organization_id', $this->organization->id)
            ->findOrFail((int) $this->sender_scope);

        return $ensureChannel->forCampus($campus);
    }
}
