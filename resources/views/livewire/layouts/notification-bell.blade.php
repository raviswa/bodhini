<div class="relative">
    @if ($visible)
        <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="notification-bell-panel"
                aria-label="Notifications, {{ $unreadCount }} unread"
                class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-md hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                <x-icon :name="'lucide-bell'" class="size-5" />
                @if ($unreadCount > 0)
                    <span class="absolute right-0.5 top-1 min-w-5 rounded-full bg-primary px-1 text-center text-xs font-semibold tabular-nums leading-5 text-primary-foreground" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                @endif
            </button>

            <div id="notification-bell-panel" x-show="open" x-cloak
                class="fixed inset-x-2 top-14 z-50 overflow-hidden rounded-lg border bg-background shadow-lg sm:absolute sm:inset-x-auto sm:right-0 sm:top-12 sm:w-96">
                <div class="flex items-center justify-between gap-3 border-b px-4 py-3">
                    <p class="text-sm font-semibold">Notifications</p>
                    @if ($unreadCount > 0)
                        <button type="button" wire:click="markAllRead" class="text-sm underline underline-offset-4">Mark all as read</button>
                    @endif
                </div>

                <ul class="max-h-96 divide-y overflow-y-auto">
                    @forelse ($unread as $notification)
                        <li wire:key="notification-{{ $notification['id'] }}">
                            <button type="button" wire:click="openNotification('{{ $notification['id'] }}')" class="block w-full px-4 py-3 text-left hover:bg-muted">
                                <span class="block break-words text-sm font-medium">{{ $notification['title'] }}</span>
                                @if (filled($notification['detail']))
                                    <span class="mt-0.5 block break-words text-sm text-muted-foreground">{{ $notification['detail'] }}</span>
                                @endif
                                <span class="mt-1 block text-xs text-muted-foreground">{{ $notification['receivedLabel'] }}</span>
                            </button>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-muted-foreground">No new notifications</li>
                    @endforelse
                </ul>

                <a href="{{ route('inbox.index') }}" class="block border-t px-4 py-3 text-center text-sm font-medium hover:bg-muted">Go to inbox</a>
            </div>
        </div>
    @endif
</div>
