<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold">Requests</h2>
            <p class="mt-1 text-sm text-muted-foreground">{{ $waitingCount }} {{ \Illuminate\Support\Str::plural('request', $waitingCount) }} waiting for the school</p>
            @if ($mayManageSignatures)
                <a href="{{ route('document-signatures.edit') }}" class="mt-2 inline-block text-sm font-medium underline underline-offset-4">Signatures and seal</a>
            @endif
        </div>
        <div class="space-y-1.5 sm:w-56">
            <label for="document-request-status" class="text-sm font-medium">Status</label>
            <select id="document-request-status" wire:model.live="status" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                <option value="all">All statuses</option>
                @foreach ($statuses as $option)
                    <option wire:key="status-{{ $option->value }}" value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <section aria-label="Document requests" class="space-y-4" wire:loading.class="opacity-60" wire:target="status">
        @forelse ($requests as $request)
            <article wire:key="document-request-{{ $request->id }}" class="flex flex-col gap-4 rounded-lg border bg-card p-4 sm:flex-row sm:items-start sm:justify-between sm:p-5">
                <div class="min-w-0 flex-1 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="min-w-0 break-words text-base font-semibold">{{ $request->template->label() }}</h3>
                        <april:badge variant="outline">{{ $request->status->label() }}</april:badge>
                        <span class="text-sm text-muted-foreground">{{ $request->student_record_id === null ? 'Staff' : 'Family' }}</span>
                    </div>
                    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div class="min-w-0">
                            <dt class="text-muted-foreground">For</dt>
                            <dd class="mt-0.5 break-words font-medium">{{ $request->subject->name }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-muted-foreground">Requested by</dt>
                            <dd class="mt-0.5 break-words font-medium">{{ $request->requestedBy->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Received</dt>
                            <dd class="mt-0.5 font-medium">{{ school_time($request->created_at)?->format('j M Y') }}</dd>
                        </div>
                    </dl>
                    @if (filled($request->purpose))
                        <p class="break-words text-sm">Purpose: {{ $request->purpose }}</p>
                    @endif
                </div>
                <div class="shrink-0">
                    <april:button-link href="{{ route('document-requests.show', $request) }}" variant="outline" aria-label="Open the {{ $request->template->label() }} request for {{ $request->subject->name }}">{{ $request->isPending() ? 'Open request' : 'View' }}</april:button-link>
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-dashed px-5 py-10 text-center">
                <h3 class="font-medium">No document requests</h3>
                <p class="mt-1 text-sm text-muted-foreground">Requests from staff and families appear here.</p>
            </div>
        @endforelse

        @if ($requests->hasPages())
            <nav aria-label="Document request pages">{{ $requests->links('components.datatable-pagination-links-view') }}</nav>
        @endif
    </section>
</div>
