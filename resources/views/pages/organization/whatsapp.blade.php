<x-app-layout>
    <x-slot:title>School WhatsApp — {{ $organization->name }}</x-slot:title>

    <div class="mx-auto max-w-4xl space-y-4 p-4 md:p-6">
        <header>
            <h1 class="text-2xl font-semibold tracking-tight">School WhatsApp</h1>
            <p class="mt-1 text-sm text-muted-foreground">Connect your academy’s WhatsApp Business number through Autom8. Org default sends when a campus has no dedicated number.</p>
        </header>

        <livewire:organization-whatsapp-connect :organization="$organization" />
    </div>
</x-app-layout>