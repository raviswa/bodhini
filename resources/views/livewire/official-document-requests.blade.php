<div class="mx-auto flex w-full max-w-3xl flex-col gap-10">
    @php
        $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
        $schoolId = $studentRecord?->school_id;
    @endphp

    <section aria-labelledby="document-ask-heading" class="flex flex-col gap-4">
        <div>
            <h2 id="document-ask-heading" class="text-base font-semibold">Request a certificate or letter</h2>
            <p class="text-sm text-muted-foreground">Choose what you need. The school prepares it and emails the PDF to you.</p>
        </div>

        @if ($refusal)
            <p class="rounded-md border p-3 text-sm text-muted-foreground">{{ $refusal }}</p>
        @else
            <form wire:submit="send" class="flex flex-col gap-4" aria-label="Request a certificate or letter">
                <div>
                    <label for="document-template" class="text-sm font-medium">Document</label>
                    <select id="document-template" wire:model.live="template" required class="{{ $controlClasses }}" {{ field_error_bindings('template') }}>
                        @foreach ($templates as $option)
                            <option wire:key="template-{{ $option->value }}" value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="template" class="mt-1" />
                    @if ($chosen)
                        <p class="mt-1 text-sm text-muted-foreground">{{ $chosen->description() }}</p>
                    @endif
                </div>
                <div>
                    <label for="document-purpose" class="text-sm font-medium">Purpose <span class="font-normal text-muted-foreground">(optional)</span></label>
                    <input id="document-purpose" wire:model="purpose" maxlength="300" placeholder="For example, a passport application" class="{{ $controlClasses }}" {{ field_error_bindings('purpose') }}>
                    <x-field-error name="purpose" class="mt-1" />
                </div>
                <div class="flex sm:justify-end">
                    <april:button type="submit" class="h-11 w-full select-none sm:w-auto" wire:loading.attr="disabled" wire:target="send">
                        <x-lucide-send class="mr-2 size-4" aria-hidden="true" />Send request
                    </april:button>
                </div>
            </form>
        @endif
    </section>

    <section aria-labelledby="document-asked-heading" class="flex flex-col gap-3">
        <h2 id="document-asked-heading" class="text-base font-semibold">Your document requests</h2>

        @if ($requests->isEmpty())
            <p class="text-sm text-muted-foreground">You have not requested any documents yet.</p>
        @else
            <ul class="divide-y border-y">
                @foreach ($requests as $request)
                    <li wire:key="document-request-{{ $request->id }}" class="flex flex-col gap-2 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium [overflow-wrap:anywhere]">{{ $request->template->label() }}</p>
                                <p class="text-sm text-muted-foreground">Requested {{ school_time($request->created_at, $schoolId)?->format('j M Y') }} · {{ $request->status->label() }}</p>
                            </div>
                            @if ($request->isPending())
                                <april:button type="button" variant="ghost" class="h-11 shrink-0 select-none" wire:click="withdraw({{ $request->id }})" wire:confirm="Take back this request? The school will stop working on it." aria-label="Take back the request for {{ $request->template->label() }}">
                                    <x-lucide-undo-2 class="mr-2 size-4" aria-hidden="true" />Take back
                                </april:button>
                            @endif
                        </div>
                        @if (filled($request->purpose))
                            <p class="text-sm [overflow-wrap:anywhere]">Purpose: {{ $request->purpose }}</p>
                        @endif
                        @if ($request->status === \App\Enums\OfficialDocumentRequestStatus::Sent)
                            <p class="text-sm [overflow-wrap:anywhere]">Emailed to {{ $request->sent_to }} on {{ school_time($request->handled_at, $schoolId)?->format('j M Y') }}.</p>
                        @endif
                        @if (filled($request->response))
                            <div class="border-l-2 pl-3">
                                <p class="text-xs text-muted-foreground">The school replied on {{ school_time($request->handled_at, $schoolId)?->format('j M Y') }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm [overflow-wrap:anywhere]">{{ $request->response }}</p>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
