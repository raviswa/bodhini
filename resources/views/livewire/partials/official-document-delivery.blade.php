{{-- Email a certificate or letter. The caller passes $controlClasses and $recipients. --}}
<form wire:submit="emailDocument" class="flex flex-col gap-4 rounded-md border p-4" aria-labelledby="delivery-heading">
    <div>
        <h2 id="delivery-heading" class="text-base font-semibold">Email to recipient</h2>
        <p class="text-sm text-muted-foreground">The PDF is attached to this email.@if ($documentRequestId !== null) Sending it completes the request.@endif</p>
    </div>

    @if (count($recipients) > 1)
        <div class="flex flex-wrap gap-2">
            @foreach ($recipients as $index => $recipient)
                <button type="button" wire:key="recipient-{{ $index }}" wire:click="chooseRecipient({{ $index }})" class="min-h-11 rounded-md border border-input px-3 text-sm hover:bg-muted">{{ $recipient['name'] }}</button>
            @endforeach
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="recipient_email" class="text-sm font-medium">Recipient email</label>
            <input type="email" id="recipient_email" wire:model="recipientEmail" required maxlength="255" class="{{ $controlClasses }}" {{ field_error_bindings('recipientEmail') }}>
            <x-field-error name="recipientEmail" class="mt-1" />
        </div>
        <div>
            <label for="recipient_name" class="text-sm font-medium">Recipient name</label>
            <input id="recipient_name" wire:model="recipientName" maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('recipientName') }}>
            <x-field-error name="recipientName" class="mt-1" />
        </div>
        <div class="sm:col-span-2">
            <label for="email_subject" class="text-sm font-medium">Subject</label>
            <input id="email_subject" wire:model="emailSubject" required maxlength="200" class="{{ $controlClasses }}" {{ field_error_bindings('emailSubject') }}>
            <x-field-error name="emailSubject" class="mt-1" />
        </div>
        <div class="sm:col-span-2">
            <label for="email_message" class="text-sm font-medium">Message</label>
            <textarea id="email_message" wire:model="emailMessage" rows="6" required maxlength="3000" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" {{ field_error_bindings('emailMessage') }}></textarea>
            <x-field-error name="emailMessage" class="mt-1" />
        </div>
    </div>

    <div>
        <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="emailDocument">
            <x-lucide-send class="mr-2 size-4" aria-hidden="true" />Send email
        </april:button>
    </div>
</form>
