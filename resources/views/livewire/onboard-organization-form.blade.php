<form wire:submit="save" class="flex max-w-3xl flex-col gap-8" aria-label="Onboard a school">
    @php
        $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
    @endphp

    <p class="text-sm text-muted-foreground">A preschool chain is one organization. This opens the organization, its first campus, and the administrator who will run them. You can add more campuses later.</p>

    <section class="space-y-4" aria-labelledby="onboard-organization-heading">
        <h2 id="onboard-organization-heading" class="text-base font-semibold">Organization</h2>
        <div>
            <label for="name" class="text-sm text-muted-foreground">Name</label>
            <input id="name" wire:model="name" required maxlength="255" class="{{ $controlClasses }}" {{ field_error_bindings('name') }}>
            <x-field-error name="name" class="mt-1" />
        </div>
        <div>
            <label for="code" class="text-sm text-muted-foreground">Code (optional)</label>
            <input id="code" wire:model="code" maxlength="50" autocomplete="off" class="{{ $controlClasses }} font-mono uppercase" {{ field_error_bindings('code') }}>
            <p class="mt-1 text-xs text-muted-foreground">Letters, numbers, dashes and underscores. Leave it empty to get one made up.</p>
            <x-field-error name="code" class="mt-1" />
        </div>
        <div>
            <label for="address" class="text-sm text-muted-foreground">Address (optional)</label>
            <input id="address" wire:model="address" maxlength="1000" autocomplete="street-address" class="{{ $controlClasses }}" {{ field_error_bindings('address') }}>
            <x-field-error name="address" class="mt-1" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="email" class="text-sm text-muted-foreground">Email (optional)</label>
                <input id="email" type="email" wire:model="email" maxlength="255" autocomplete="email" class="{{ $controlClasses }}" {{ field_error_bindings('email') }}>
                <x-field-error name="email" class="mt-1" />
            </div>
            <div>
                <label for="phone" class="text-sm text-muted-foreground">Phone (optional)</label>
                <input id="phone" type="tel" wire:model="phone" maxlength="50" autocomplete="tel" class="{{ $controlClasses }}" {{ field_error_bindings('phone') }}>
                <x-field-error name="phone" class="mt-1" />
            </div>
        </div>
        <div>
            <label for="trialEndsAt" class="text-sm text-muted-foreground">Trial ends</label>
            <input id="trialEndsAt" type="date" wire:model="trialEndsAt" required class="{{ $controlClasses }}" {{ field_error_bindings('trialEndsAt') }}>
            <p class="mt-1 text-xs text-muted-foreground">The trial stays open until you change the subscription. Nothing happens on this date by itself.</p>
            <x-field-error name="trialEndsAt" class="mt-1" />
        </div>
    </section>

    <section class="space-y-4 border-t pt-6" aria-labelledby="onboard-campus-heading">
        <h2 id="onboard-campus-heading" class="text-base font-semibold">First campus</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="campusName" class="text-sm text-muted-foreground">Campus name</label>
                <input id="campusName" wire:model="campusName" required maxlength="255" class="{{ $controlClasses }}" {{ field_error_bindings('campusName') }}>
                <x-field-error name="campusName" class="mt-1" />
            </div>
            <div>
                <label for="campusInitials" class="text-sm text-muted-foreground">Short name (optional)</label>
                <input id="campusInitials" wire:model="campusInitials" maxlength="10" class="{{ $controlClasses }}" {{ field_error_bindings('campusInitials') }}>
                <x-field-error name="campusInitials" class="mt-1" />
            </div>
            <div>
                <label for="campusPhone" class="text-sm text-muted-foreground">Phone (optional)</label>
                <input id="campusPhone" type="tel" wire:model="campusPhone" maxlength="255" class="{{ $controlClasses }}" {{ field_error_bindings('campusPhone') }}>
                <x-field-error name="campusPhone" class="mt-1" />
            </div>
            <div class="sm:col-span-2">
                <label for="campusEmail" class="text-sm text-muted-foreground">Email (optional)</label>
                <input id="campusEmail" type="email" wire:model="campusEmail" maxlength="255" class="{{ $controlClasses }}" {{ field_error_bindings('campusEmail') }}>
                <x-field-error name="campusEmail" class="mt-1" />
            </div>
        </div>
        <x-school-address-fields prefix="campus" :countries="$countries" wire />
    </section>

    <section class="space-y-4 border-t pt-6" aria-labelledby="onboard-admin-heading">
        <h2 id="onboard-admin-heading" class="text-base font-semibold">Administrator</h2>
        <p class="text-sm text-muted-foreground">This person runs the organization and the first campus. They receive an invitation to set a password.</p>
        <div>
            <label for="adminName" class="text-sm text-muted-foreground">Name</label>
            <input id="adminName" wire:model="adminName" required maxlength="100" autocomplete="name" class="{{ $controlClasses }}" {{ field_error_bindings('adminName') }}>
            <x-field-error name="adminName" class="mt-1" />
        </div>
        <div>
            <label for="adminEmail" class="text-sm text-muted-foreground">Email</label>
            <input id="adminEmail" type="email" wire:model="adminEmail" required maxlength="100" autocomplete="off" class="{{ $controlClasses }}" {{ field_error_bindings('adminEmail') }}>
            <x-field-error name="adminEmail" class="mt-1" />
        </div>
    </section>

    <div class="flex justify-end">
        <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="save">Onboard the school</april:button>
    </div>
</form>
