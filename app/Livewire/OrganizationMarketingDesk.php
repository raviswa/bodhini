<?php

namespace App\Livewire;

use App\Actions\Autom8\CancelOrganizationMarketingBroadcast;
use App\Actions\Autom8\EnsureTenantWhatsappChannel;
use App\Actions\Autom8\PreviewOrganizationMarketingBroadcast;
use App\Actions\Autom8\SendOrganizationMarketingBroadcast;
use App\Actions\Autom8\SubmitWhatsappMarketingTemplate;
use App\Actions\Autom8\SyncAutom8MarketingAudience;
use App\Actions\Autom8\SyncWhatsappMarketingTemplate;
use App\Contracts\Autom8\Autom8Client;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Autom8MarketingAudience;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappTemplateBinding;
use App\Services\Autom8\Autom8MarketingAudienceContactBuilder;
use App\Services\Autom8\EducationMarketingQuietHours;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;
use Throwable;

class OrganizationMarketingDesk extends Component
{
    use DispatchesStatusNotifications;

    public Organization $organization;

    /** 'org' or a campus school id */
    public string $sender_scope = 'org';

    public string $headline = '';

    public string $body = '';

    public bool $confirming = false;

    /** @var array<string, mixed>|null */
    public ?array $sendPreview = null;

    public function mount(Organization $organization, TenantWhatsappChannelResolver $channels): void
    {
        $this->organization = $organization;
        $this->authorize('view', $organization);
        $this->sender_scope = $channels->defaultSenderScope($organization);
    }

    public function render(
        EnsureTenantWhatsappChannel $ensureChannel,
        Autom8MarketingAudienceContactBuilder $contacts,
        EducationMarketingQuietHours $quietHours,
        Autom8Client $client,
    ): View {
        $campuses = $this->organization->schools()->orderBy('name')->get(['id', 'name', 'public_id']);
        $channel = $this->selectedChannel($ensureChannel);
        $school = $this->selectedSchool();
        $optedIn = $school === null ? [] : $contacts->buildForCampus($this->organization, $school);
        $consentCounts = $this->consentCounts();
        $audience = $this->latestAudience($channel);
        $usage = $this->usageReport($client, $channel);
        $template = $this->marketingTemplate($channel);

        return view('livewire.organization-marketing-desk', [
            'campuses' => $campuses,
            'channel' => $channel,
            'school' => $school,
            'optedInCount' => count($optedIn),
            'consentCounts' => $consentCounts,
            'audience' => $audience,
            'usage' => $usage,
            'template' => $template,
            'quietHours' => $quietHours->isQuiet($this->organization),
            'canSend' => $channel->canSendMessages() && $channel->marketing_module_enabled,
        ]);
    }

    public function submitMarketingTemplate(
        SubmitWhatsappMarketingTemplate $submit,
        EnsureTenantWhatsappChannel $ensureChannel,
    ): void {
        $channel = $this->selectedChannel($ensureChannel);
        Gate::authorize('manageTemplates', $channel);

        try {
            $binding = $submit->submit($this->organization, $channel, auth()->user());
        } catch (InvalidArgumentException $exception) {
            $this->addError('marketing', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('marketing', 'The marketing template could not be submitted. Autom8 is unavailable or not configured on this server.');

            return;
        }

        $this->notify('Submitted the announcement marketing template. Meta status: '.$binding->status->value.'.');
    }

    public function refreshMarketingTemplate(
        SyncWhatsappMarketingTemplate $sync,
        EnsureTenantWhatsappChannel $ensureChannel,
    ): void {
        $channel = $this->selectedChannel($ensureChannel);
        Gate::authorize('manageTemplates', $channel);

        try {
            $binding = $sync->sync($this->organization, $channel, auth()->user());
        } catch (InvalidArgumentException $exception) {
            $this->addError('marketing', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('marketing', 'The marketing template status could not be refreshed. Autom8 is unavailable or not configured on this server.');

            return;
        }

        $this->notify('Marketing template status: '.$binding->status->value.'.');
    }

    public function syncAudience(SyncAutom8MarketingAudience $sync, EnsureTenantWhatsappChannel $ensureChannel): void
    {
        $channel = $this->selectedChannel($ensureChannel);
        $school = $this->selectedSchool();

        if ($school === null) {
            $this->addError('marketing', 'Add a campus before syncing a marketing audience.');

            return;
        }

        Gate::authorize('sendBroadcasts', $channel);

        try {
            $audience = $sync->sync($this->organization, $channel, $school);
        } catch (InvalidArgumentException $exception) {
            $this->addError('marketing', $exception->getMessage());

            return;
        }

        $this->notify("Synced {$audience->last_contact_count} marketing-opted-in guardians.");
    }

    public function previewBroadcast(
        PreviewOrganizationMarketingBroadcast $preview,
        EnsureTenantWhatsappChannel $ensureChannel,
    ): void {
        $channel = $this->selectedChannel($ensureChannel);
        $school = $this->selectedSchool();

        if ($school === null) {
            $this->addError('marketing', 'Add a campus before sending a marketing message.');

            return;
        }

        Gate::authorize('sendBroadcasts', $channel);

        $this->validate([
            'headline' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:900'],
        ]);

        try {
            $this->sendPreview = $preview->preview($this->organization, $channel, $school);
            $this->confirming = true;
        } catch (InvalidValueException $exception) {
            $this->addError('marketing', $exception->getMessage());
        }
    }

    public function cancelPreview(): void
    {
        $this->confirming = false;
        $this->sendPreview = null;
    }

    public function sendBroadcast(
        SendOrganizationMarketingBroadcast $send,
        EnsureTenantWhatsappChannel $ensureChannel,
    ): void {
        if (!$this->confirming) {
            $this->addError('marketing', 'Review the audience, exclusions, and estimated cost before sending.');

            return;
        }

        $channel = $this->selectedChannel($ensureChannel);
        $school = $this->selectedSchool();

        if ($school === null) {
            $this->addError('marketing', 'Add a campus before sending a marketing message.');

            return;
        }

        Gate::authorize('sendBroadcasts', $channel);

        $this->validate([
            'headline' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:900'],
        ]);

        try {
            $result = $send->send(
                $this->organization,
                $channel,
                $school,
                $this->headline,
                $this->body,
                auth()->user(),
            );
        } catch (InvalidValueException $exception) {
            $this->addError('marketing', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('marketing', 'The marketing message could not be queued. Autom8 is unavailable or not configured on this server.');

            return;
        }

        $this->headline = '';
        $this->body = '';
        $this->confirming = false;
        $this->sendPreview = null;
        $audience = $result['staff_only'] ? 'staff' : 'opted-in guardians';
        $this->notify("Queued {$result['queued']} marketing messages to {$audience}. Skipped {$result['skipped']}.");
    }

    public function cancelScheduledSends(
        CancelOrganizationMarketingBroadcast $cancel,
        EnsureTenantWhatsappChannel $ensureChannel,
    ): void {
        $channel = $this->selectedChannel($ensureChannel);
        Gate::authorize('sendBroadcasts', $channel);

        $cancelled = $cancel->cancel($this->organization, $channel, auth()->user());
        $this->notify("Cancelled {$cancelled} scheduled marketing messages.");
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

    private function selectedSchool(): ?School
    {
        if ($this->sender_scope !== 'org') {
            return School::query()
                ->where('organization_id', $this->organization->id)
                ->find((int) $this->sender_scope);
        }

        return $this->organization->schools()->orderBy('name')->first();
    }

    /**
     * @return array{opted_in: int, opted_out: int, unknown: int}
     */
    private function consentCounts(): array
    {
        if (!Schema::hasTable('guardian_marketing_consents')) {
            return ['opted_in' => 0, 'opted_out' => 0, 'unknown' => 0];
        }

        $rows = GuardianMarketingConsent::query()
            ->where('organization_id', $this->organization->id)
            ->get(['opted_in_at', 'opted_out_at']);

        $optedIn = 0;
        $optedOut = 0;

        foreach ($rows as $row) {
            if ($row->opted_out_at !== null) {
                $optedOut++;
            } elseif ($row->opted_in_at !== null) {
                $optedIn++;
            }
        }

        return [
            'opted_in' => $optedIn,
            'opted_out' => $optedOut,
            'unknown' => max(0, $rows->count() - $optedIn - $optedOut),
        ];
    }

    private function marketingTemplate(TenantWhatsappChannel $channel): ?WhatsappTemplateBinding
    {
        if (!Schema::hasTable('whatsapp_template_bindings')) {
            return null;
        }

        return WhatsappTemplateBinding::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->where('system_slug', SyncWhatsappMarketingTemplate::SLUG)
            ->where('language', SyncWhatsappMarketingTemplate::LANGUAGE)
            ->first();
    }

    private function latestAudience(TenantWhatsappChannel $channel): ?Autom8MarketingAudience
    {
        if (!Schema::hasTable('autom8_marketing_audiences')) {
            return null;
        }

        return Autom8MarketingAudience::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->latest('last_synced_at')
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function usageReport(Autom8Client $client, TenantWhatsappChannel $channel): ?array
    {
        if (!$channel->canSendMessages() || $channel->api_key === null) {
            return null;
        }

        try {
            return $client->fetchUsage(
                (string) $channel->api_key,
                now()->subDays(7)->toDateString(),
                now()->toDateString(),
                $channel->isOrgDefault() ? null : $channel->campus_key,
                (string) Str::ulid(),
            );
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
