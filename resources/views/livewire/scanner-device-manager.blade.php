<div class="space-y-6">
    @if ($plaintextToken)
        <april:card>
            <slot:title>Device token (copy now)</slot:title>
            <slot:description>This value is shown once. The app sends it as a Bearer token on each scan.</slot:description>
            <slot:content>
                <code class="block break-all rounded bg-gray-100 p-3 text-sm">{{ $plaintextToken }}</code>
            </slot:content>
        </april:card>
    @endif

    <april:card>
        <slot:title>Register a scanner</slot:title>
        <slot:content>
            <form wire:submit="register" class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium" for="scanner-name">Name</label>
                    <input id="scanner-name" type="text" wire:model="name" class="w-full rounded-md border-gray-300 shadow-sm" placeholder="Front desk tablet">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="scanner-uuid">Device id</label>
                    <input id="scanner-uuid" type="text" wire:model="deviceUuid" class="w-full rounded-md border-gray-300 shadow-sm">
                    @error('deviceUuid') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="scanner-platform">Platform</label>
                    <select id="scanner-platform" wire:model="platform" class="w-full rounded-md border-gray-300 shadow-sm">
                        <option value="android">Android</option>
                        <option value="ios">iOS</option>
                        <option value="web_stopgap">Web</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <april:button type="submit">Register</april:button>
                </div>
            </form>
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Devices</slot:title>
        <slot:content>
            @if ($devices->isEmpty())
                <p class="text-sm text-gray-600">No scanners registered yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-gray-500">
                                <th class="py-2 pr-3 font-medium">Name</th>
                                <th class="py-2 pr-3 font-medium">Owner</th>
                                <th class="py-2 pr-3 font-medium">Status</th>
                                <th class="py-2 pr-3 font-medium">Last seen</th>
                                <th class="py-2 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($devices as $device)
                                <tr class="border-b border-gray-100" wire:key="scanner-{{ $device->id }}">
                                    <td class="py-2 pr-3 font-medium">{{ $device->name }}</td>
                                    <td class="py-2 pr-3">{{ $device->user?->name }}</td>
                                    <td class="py-2 pr-3">{{ $device->status->label() }}</td>
                                    <td class="py-2 pr-3">{{ $device->last_seen_at?->toDateTimeString() ?? '—' }}</td>
                                    <td class="py-2">
                                        @if ($device->status === $activeStatus)
                                            <april:button type="button" size="sm" variant="secondary" wire:click="revoke({{ $device->id }})" wire:confirm="Revoke this scanner?">
                                                Revoke
                                            </april:button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </slot:content>
    </april:card>
</div>
