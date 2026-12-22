<form wire:submit="save" class="space-y-4">
    <div class="grid gap-4 md:grid-cols-2">
        <label class="block text-sm">
            <span class="font-medium">Document title</span>
            <input wire:model="documentTitle" type="text" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2" />
            @error('documentTitle') <span class="text-sm text-destructive">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm">
            <span class="font-medium">Subtitle (optional)</span>
            <input wire:model="headerSubtitle" type="text" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2" placeholder="e.g. Official acknowledgement" />
        </label>
        <label class="block text-sm md:col-span-2">
            <span class="font-medium">Footer note</span>
            <textarea wire:model="footerText" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2"></textarea>
        </label>
        <label class="block text-sm">
            <span class="font-medium">Accent colour</span>
            <input wire:model="accentColor" type="text" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2" placeholder="#0F766E" />
            @error('accentColor') <span class="text-sm text-destructive">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm">
            <span class="font-medium">Signature line label</span>
            <input wire:model="signatureLabel" type="text" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2" />
        </label>
    </div>

    <fieldset class="grid gap-2 text-sm md:grid-cols-2">
        <legend class="mb-2 font-medium">Show on receipt</legend>
        <label class="flex items-center gap-2"><input wire:model="showLogo" type="checkbox" class="rounded border-input" /> Campus logo</label>
        <label class="flex items-center gap-2"><input wire:model="showCampusAddress" type="checkbox" class="rounded border-input" /> Campus address</label>
        <label class="flex items-center gap-2"><input wire:model="showPaymentReference" type="checkbox" class="rounded border-input" /> Payment reference</label>
        <label class="flex items-center gap-2"><input wire:model="showGstBreakdown" type="checkbox" class="rounded border-input" /> GSTIN / GST amount</label>
    </fieldset>

    <p class="text-xs text-muted-foreground">Logo comes from campus details. Upload or change it under campus settings.</p>

    <april:button type="submit" variant="default">Save layout</april:button>
</form>