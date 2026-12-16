<div class="space-y-6">
    @error('sync')
        <april:alert variant="destructive">
            <slot:title>The FAQ was not sent</slot:title>
            <slot:description>{{ $message }}</slot:description>
        </april:alert>
    @enderror

    <april:card>
        <slot:title>Questions guardians ask</slot:title>
        <slot:description>
            Write each question on its own line with the answer under it. Leave a blank line between questions.
            @if ($lastSyncedAt)
                Last sent {{ school_time(\Illuminate\Support\Carbon::parse($lastSyncedAt))?->format('j M Y, H:i') }}.
            @endif
        </slot:description>
        <slot:content>
            <form wire:submit="sync" class="space-y-4">
                <div class="flex flex-col gap-2">
                    <april:label for="faq-text">FAQ</april:label>
                    <april:textarea id="faq-text" wire:model="faqText" rows="10" placeholder="Q: When does school open?&#10;A: At 8:30 am on weekdays." />
                    <x-field-error name="faqText" />
                </div>

                <div class="flex flex-col gap-2">
                    <april:label for="brochure-markdown">Brochure text</april:label>
                    <april:textarea id="brochure-markdown" wire:model="brochureMarkdown" rows="5" placeholder="Optional" />
                    <x-field-error name="brochureMarkdown" />
                </div>

                <april:button type="submit" wire:loading.attr="disabled">
                    <x-lucide-refresh-cw class="mr-2 size-4" />
                    Save and send to WhatsApp
                </april:button>
            </form>
        </slot:content>
    </april:card>
</div>