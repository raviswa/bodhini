<section aria-labelledby="request-details-heading" class="flex flex-col gap-4 rounded-lg border bg-card p-4 sm:p-5">
    <div class="flex flex-wrap items-center gap-2">
        <h2 id="request-details-heading" class="text-base font-semibold">Request</h2>
        <april:badge variant="outline">{{ $documentRequest->status->label() }}</april:badge>
    </div>

    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
        <div class="min-w-0">
            <dt class="text-muted-foreground">Requested by</dt>
            <dd class="mt-0.5 break-words font-medium">{{ $documentRequest->requestedBy->name }}</dd>
        </div>
        <div>
            <dt class="text-muted-foreground">Received</dt>
            <dd class="mt-0.5 font-medium">{{ school_time($documentRequest->created_at)?->format('j M Y') }}</dd>
        </div>
        <div class="min-w-0">
            <dt class="text-muted-foreground">Purpose</dt>
            <dd class="mt-0.5 break-words font-medium">{{ $documentRequest->purpose ?? 'Not given' }}</dd>
        </div>
        @if ($documentRequest->status === \App\Enums\OfficialDocumentRequestStatus::Sent)
            <div class="min-w-0">
                <dt class="text-muted-foreground">Emailed to</dt>
                <dd class="mt-0.5 break-words font-medium">{{ $documentRequest->sent_to }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-muted-foreground">Reference number</dt>
                <dd class="mt-0.5 break-words font-medium">{{ $documentRequest->reference }}</dd>
            </div>
        @endif
        @if ($documentRequest->handled_at)
            <div class="min-w-0">
                <dt class="text-muted-foreground">Closed</dt>
                <dd class="mt-0.5 break-words font-medium">{{ school_time($documentRequest->handled_at)?->format('j M Y') }}@if ($documentRequest->handledBy) by {{ $documentRequest->handledBy->name }}@endif</dd>
            </div>
        @endif
    </dl>

    @if (filled($documentRequest->response))
        <div class="rounded-md bg-muted/50 px-3 py-2.5 text-sm">
            <p class="font-medium">Reason given</p>
            <p class="mt-1 whitespace-pre-line break-words text-muted-foreground">{{ $documentRequest->response }}</p>
        </div>
    @endif

    @if ($documentRequest->isPending())
        @unless ($mayIssue)
            <p class="rounded-md border p-3 text-sm text-muted-foreground">You cannot prepare this document. Somebody with access to the records it needs can issue it, or you can decline the request.</p>
        @endunless

        <div class="border-t pt-4">
            <h3 class="text-sm font-semibold">Decline this request</h3>
            <form wire:submit="decline" class="mt-3 flex max-w-xl flex-col gap-3" aria-label="Decline this request">
                <div>
                    <label for="decline-reason" class="text-sm font-medium">Reason</label>
                    <textarea id="decline-reason" wire:model="reason" rows="3" required maxlength="2000" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" {{ field_error_bindings('reason') }}></textarea>
                    <x-field-error name="reason" class="mt-1" />
                    <p class="mt-1 text-sm text-muted-foreground">The requester sees this reason and receives it by email.</p>
                </div>
                <div>
                    <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="decline">Decline request</april:button>
                </div>
            </form>
        </div>
    @else
        <x-field-error name="reason" />
    @endif
</section>
