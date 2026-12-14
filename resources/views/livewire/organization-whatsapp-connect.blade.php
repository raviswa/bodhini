<div class="space-y-6" @if ($activeSession && !$activeSession->callback_received_at) wire:poll.5s @endif>
    <april:card>
        <slot:title>Before you connect</slot:title>
        <slot:content class="list-disc space-y-2 pl-5 text-sm text-muted-foreground">
            <li>Dedicated WhatsApp number, or Business App number with <strong>Coexistence</strong> ready.</li>
            <li>GST / Udyam / Trust certificate for Meta business verification.</li>
            <li>Display name matches your signboard; you are admin of the school’s Meta business portfolio.</li>
            <li>Payment method ready to add on Meta (customers pay Meta directly).</li>
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Sender</slot:title>
        <slot:content class="space-y-4">
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="sender-scope">Which number are you connecting?</label>
                <select id="sender-scope" wire:model.live="sender_scope" class="h-10 max-w-md rounded-md border border-input bg-background px-3 text-sm">
                    <option value="org">Organization default (all campuses fallback)</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}">Campus: {{ $campus->name }}</option>
                    @endforeach
                </select>
            </div>

            @php($channel = $selectedChannel)
            <div class="rounded-lg border p-4 text-sm">
                <p class="font-medium">Status: {{ $channel->status->label() }}</p>
                @if ($channel->display_phone_number)
                    <p class="mt-1 text-muted-foreground">{{ $channel->display_phone_number }}</p>
                @endif
                @if ($channel->quality_rating)
                    <p class="mt-1 text-muted-foreground">Quality: {{ $channel->quality_rating }}</p>
                @endif
            </div>

            <x-display-validation-errors />

            @can('connect', $channel)
                <april:button type="button" wire:click="startConnect" wire:loading.attr="disabled">
                    Connect School WhatsApp
                </april:button>
            @else
                <p class="text-sm text-muted-foreground">You need organization manage access and the WhatsApp connect permission.</p>
            @endcan
        </slot:content>
    </april:card>

    @php($channel = $selectedChannel)
    @if ($channel->canSendMessages() && $channel->marketing_module_enabled)
        <april:card>
            <slot:title>Marketing module</slot:title>
            <slot:content class="space-y-3 text-sm">
                <p class="text-muted-foreground">Sync opted-in guardians (marketing consent only), then open Autom8’s desktop marketing console in a new tab.</p>
                <x-display-validation-errors errorBag="marketing" />
                @can('sendBroadcasts', $channel)
                    <div class="flex flex-wrap gap-2">
                        <april:button type="button" variant="outline" wire:click="syncMarketingAudience" wire:loading.attr="disabled">Sync audience</april:button>
                        <april:button type="button" wire:click="launchMarketing" wire:loading.attr="disabled">Open marketing console</april:button>
                    </div>
                @endcan
            </slot:content>
        </april:card>
    @endif

    @if ($activeSession)
        <april:card>
            <slot:title>Finish setup</slot:title>
            <slot:content class="space-y-3 text-sm">
                @if ($activeSession->callback_received_at)
                    <p>Meta signup finished. Claim credentials once to store encrypted keys in Bodhini.</p>
                    <april:button type="button" wire:click="claimCredentials">Complete connection</april:button>
                @else
                    <p>Waiting for Meta Embedded Signup to finish… keep this page open or return after completing the popup.</p>
                    @if ($activeSession->connect_url)
                        <p><a href="{{ $activeSession->connect_url }}" target="_blank" rel="noopener" class="text-sky-600 underline">Re-open connect page</a></p>
                    @endif
                @endif
            </slot:content>
        </april:card>
    @endif

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('open-autom8-connect', ({ url }) => {
                if (url) {
                    window.open(url, '_blank', 'noopener,noreferrer');
                }
            });
            Livewire.on('open-autom8-marketing', ({ url }) => {
                if (url) {
                    window.open(url, '_blank', 'noopener,noreferrer');
                }
            });
        });
    </script>
</div>