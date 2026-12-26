<?php

namespace App\Livewire;

use App\Actions\Autom8\BeginAutom8WhatsappConnect;
use App\Actions\Autom8\CaptureGuardianMarketingConsent;
use App\Actions\Autom8\ChangeAutom8WhatsappNumber;
use App\Actions\Autom8\ClaimAutom8WhatsappConnect;
use App\Actions\Autom8\EnsureTenantWhatsappChannel;
use App\Actions\Autom8\LaunchAutom8MarketingSession;
use App\Actions\Autom8\LinkExistingAutom8Whatsapp;
use App\Actions\Autom8\MirrorAutom8WhatsappConnection;
use App\Actions\Autom8\SendAutom8WhatsappTest;
use App\Actions\Autom8\SyncAutom8MarketingAudience;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\WhatsappConnectionState;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Autom8ConnectSession;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;
use Throwable;

class OrganizationWhatsappConnect extends Component
{
    use DispatchesStatusNotifications;

    public Organization $organization;

    /** 'org' or a campus school id */
    public string $sender_scope = 'org';

    public ?int $active_connect_session_id = null;

    public string $onboarding_path = 'A';

    public string $ownership_model = 'company_owned';

    public string $consent_phone = '';

    public string $consent_form_id = '';

    public string $autom8_tenant_id = '';

    /** @var array<string, mixed>|null */
    public ?array $disconnect_export = null;

    public function mount(Organization $organization): void
    {
        $this->organization = $organization;
        $this->authorize('view', $organization);
    }

    public function render(EnsureTenantWhatsappChannel $ensureChannel, MirrorAutom8WhatsappConnection $mirror, Autom8PartnerClient $partner): View
    {
        try {
            $campuses = $this->organization->schools()->orderBy('name')->get(['id', 'name', 'public_id']);
            $orgChannel = $ensureChannel->forOrganizationDefault($this->organization);
            $activeSession = $this->activeConnectSession();
            $connection = $this->refreshMirror($mirror, $partner);
            $guardianStatuses = $this->guardianStatuses();
            $campusChannels = TenantWhatsappChannel::query()
                ->where('organization_id', $this->organization->id)
                ->where('campus_key', '!=', TenantWhatsappChannel::ORG_CAMPUS_KEY)
                ->get()
                ->keyBy('school_id');
            $selectedChannel = $this->selectedChannel($ensureChannel);
        } catch (Throwable $exception) {
            report($exception);

            $fallbackChannel = $ensureChannel->forOrganizationDefault($this->organization);
            $fallbackConnection = $this->notLinkedConnection();

            return view('livewire.organization-whatsapp-connect', [
                'campuses' => collect(),
                'orgChannel' => $fallbackChannel,
                'campusChannels' => collect(),
                'activeSession' => null,
                'selectedChannel' => $fallbackChannel,
                'connection' => $fallbackConnection,
                'currentWhatsappNumber' => $this->currentWhatsappNumber($fallbackConnection, $fallbackChannel),
                'guardianStatuses' => [],
            ]);
        }

        return view('livewire.organization-whatsapp-connect', [
            'campuses' => $campuses,
            'orgChannel' => $orgChannel,
            'campusChannels' => $campusChannels,
            'activeSession' => $activeSession,
            'selectedChannel' => $selectedChannel,
            'connection' => $connection,
            'currentWhatsappNumber' => $this->currentWhatsappNumber($connection, $orgChannel),
            'guardianStatuses' => $guardianStatuses,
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

        $mirrored = WhatsappConnection::query()->where('organization_id', $this->organization->id)->first();
        if ($mirrored?->state === WhatsappConnectionState::Connected) {
            $this->addError('connect', 'This WhatsApp number is already connected. Disconnect Autom8 before connecting a different sender.');

            return;
        }

        try {
            $session = $this->sender_scope === 'org'
                ? $begin->beginOrgDefault($this->organization, auth()->user(), $this->onboarding_path, $this->ownership_model)
                : $begin->beginForCampus(
                    $this->organization,
                    School::query()->where('organization_id', $this->organization->id)->findOrFail((int) $this->sender_scope),
                    auth()->user(),
                    $this->onboarding_path,
                    $this->ownership_model,
                );
        } catch (InvalidArgumentException $exception) {
            $this->addError('connect', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('connect', $this->autom8UnavailableMessage());

            return;
        }

        $this->active_connect_session_id = $session->id;
        $this->dispatch('open-autom8-connect', url: $session->connect_url);
        $this->notify('WhatsApp setup opened in a new tab. Return here when Meta finishes.');
    }

    public function linkExisting(LinkExistingAutom8Whatsapp $link): void
    {
        $channel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($this->organization);
        Gate::authorize('connect', $channel);

        $this->validate([
            'autom8_tenant_id' => ['required', 'uuid'],
        ]);

        try {
            $link->link($this->organization, $this->autom8_tenant_id);
        } catch (InvalidArgumentException $exception) {
            $this->addError('autom8_tenant_id', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('autom8_tenant_id', $this->autom8UnavailableMessage());

            return;
        }

        $this->notify('Existing Autom8 number linked. Connected only after a real test send and a received webhook.');
    }

    public function changeWhatsappNumber(ChangeAutom8WhatsappNumber $change): void
    {
        $channel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($this->organization);
        Gate::authorize('connect', $channel);

        try {
            $result = $change->change($this->organization);
            $this->disconnect_export = $result['export'];
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('connect', $this->autom8UnavailableMessage());

            return;
        }

        $this->autom8_tenant_id = '';
        $this->notify('The current WhatsApp number is unlinked from Bodhini. Link another existing Autom8 number, or connect a new WABA API number.');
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
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('connect', $this->autom8UnavailableMessage());

            return;
        }

        $this->active_connect_session_id = null;
        $this->notify('Signup credentials are stored. The number is connected only after Autom8 records a test send and a webhook.');
    }

    public function sendTestMessage(SendAutom8WhatsappTest $sendTest): void
    {
        $channel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($this->organization);
        Gate::authorize('connect', $channel);

        try {
            $sendTest->send($this->organization);
        } catch (InvalidArgumentException $exception) {
            $this->addError('connect', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('connect', $this->autom8UnavailableMessage());

            return;
        }

        $this->notify('Test message sent. Connected only after Autom8 also receives a webhook for this number.');
    }

    public function captureConsent(CaptureGuardianMarketingConsent $capture): void
    {
        $channel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($this->organization);
        Gate::authorize('connect', $channel);

        $this->validate([
            'consent_phone' => ['required', 'string', 'max:32'],
            'consent_form_id' => ['required', 'string', 'max:64'],
        ]);

        try {
            $capture->capture(
                $this->organization,
                $this->consent_phone,
                'admission_form',
                $this->consent_form_id,
                auth()->user(),
            );
        } catch (InvalidArgumentException $exception) {
            $this->addError('consent', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('consent', $exception->getMessage() === 'opt_out_cannot_be_overridden'
                ? 'This guardian opted out. Only the guardian can opt back in on WhatsApp.'
                : $this->autom8UnavailableMessage());

            return;
        }

        $this->consent_phone = '';
        $this->consent_form_id = '';
        $this->notify('Consent evidence was sent to Autom8.');
    }

    public function disconnectWhatsapp(Autom8PartnerClient $partner, MirrorAutom8WhatsappConnection $mirror): void
    {
        $channel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($this->organization);
        Gate::authorize('connect', $channel);

        try {
            $result = $partner->disconnectConnection(
                (string) $this->organization->public_id,
                '{}',
                (string) Str::ulid(),
                (string) Str::ulid(),
            );
            $mirror->mirror($this->organization, $result['connection']);
            $this->disconnect_export = $result['export'];
        } catch (Throwable $exception) {
            report($exception);

            try {
                $remote = $partner->getConnection((string) $this->organization->public_id, (string) Str::ulid());
                $mirror->mirror($this->organization, $remote);
            } catch (Throwable $refreshException) {
                report($refreshException);
            }

            $this->addError('connect', $this->autom8UnavailableMessage());

            return;
        }

        $this->notify('Autom8 access was removed. The school still owns the Messaging account.');
    }

    private function refreshMirror(MirrorAutom8WhatsappConnection $mirror, Autom8PartnerClient $partner): WhatsappConnection
    {
        if (!Schema::hasTable('whatsapp_connections')) {
            return $this->notLinkedConnection();
        }

        try {
            $remote = $partner->getConnection((string) $this->organization->public_id, (string) Str::ulid());
            $mirror->mirror($this->organization, $remote);
        } catch (Throwable $exception) {
            report($exception);
        }

        return WhatsappConnection::query()->firstOrCreate(
            ['organization_id' => $this->organization->id],
            ['state' => 'not_linked'],
        );
    }

    private function currentWhatsappNumber(WhatsappConnection $connection, TenantWhatsappChannel $channel): ?string
    {
        if ($connection->state === WhatsappConnectionState::Disconnected) {
            return null;
        }

        $fromConnection = $connection->currentDisplayNumber();

        if ($fromConnection !== null) {
            return $fromConnection;
        }

        if (filled($channel->display_phone_number)) {
            return (string) $channel->display_phone_number;
        }

        $fromMappedChannel = TenantWhatsappChannel::query()
            ->where('organization_id', $this->organization->id)
            ->whereNotNull('display_phone_number')
            ->where('display_phone_number', '!=', '')
            ->value('display_phone_number');

        return is_string($fromMappedChannel) && $fromMappedChannel !== '' ? $fromMappedChannel : null;
    }

    private function notLinkedConnection(): WhatsappConnection
    {
        $connection = new WhatsappConnection([
            'organization_id' => $this->organization->id,
            'state' => 'not_linked',
            'next_step' => 'This school is not linked to an Autom8 WhatsApp tenant.',
            'phone_numbers' => [],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
        ]);

        return $connection;
    }

    /**
     * @return list<array{name: string, phone: string, status: string, source: string|null, captured_at: string|null, last_delivery_status: string|null}>
     */
    private function guardianStatuses(): array
    {
        $schoolIds = $this->organization->schools()->pluck('id');
        $learnerIds = DB::table('student_records')->whereIn('school_id', $schoolIds)->pluck('user_id');
        $guardianIds = DB::table('parent_record_user')
            ->join('parent_records', 'parent_records.id', '=', 'parent_record_user.parent_record_id')
            ->whereIn('parent_record_user.user_id', $learnerIds)
            ->pluck('parent_records.user_id');

        $guardians = User::query()
            ->whereIn('id', $guardianIds)
            ->whereNotNull('phone')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        if (!Schema::hasTable('guardian_marketing_consents')) {
            return [];
        }

        $consents = GuardianMarketingConsent::query()
            ->where('organization_id', $this->organization->id)
            ->get()
            ->keyBy('phone_e164');

        $rows = [];

        foreach ($guardians as $guardian) {
            $consent = $consents->get((string) $guardian->phone);
            $captured = null;
            $status = 'unknown';
            $source = null;
            $delivery = null;

            if ($consent instanceof GuardianMarketingConsent) {
                $captured = $consent->captured_at ?? $consent->opted_in_at;
                $status = $consent->marketingStatus();
                $source = $consent->source;
                $delivery = $consent->last_delivery_status;
            }

            $rows[] = [
                'name' => $guardian->name,
                'phone' => (string) $guardian->phone,
                'status' => $status,
                'source' => $source,
                'captured_at' => $captured === null ? null : (string) $captured,
                'last_delivery_status' => $delivery,
            ];
        }

        return $rows;
    }

    private function autom8UnavailableMessage(): string
    {
        return 'WhatsApp setup could not start. Autom8 is unavailable or not configured on this server.';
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
                ->where(function ($query): void {
                    $query->where('expires_at', '>', now())
                        ->orWhereNotNull('callback_received_at');
                })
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
