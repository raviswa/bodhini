<?php

namespace App\Livewire;

use App\Enums\WorkInboxKind;
use App\Services\Inbox\WorkInbox;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * List every request waiting for the signed-in person.
 */
class WorkInboxList extends Component
{
    private const PER_KIND = 100;

    #[Url(except: '')]
    public string $kind = '';

    protected WorkInbox $inbox;

    public function boot(WorkInbox $inbox): void
    {
        abort_unless($inbox->mayOpen(auth()->user()), 403);
        $this->inbox = $inbox;
    }

    public function render(): View
    {
        $person = auth()->user();
        $counts = $this->inbox->counts($person);
        $selected = isset($counts[$this->kind]) ? WorkInboxKind::from($this->kind) : null;
        $items = $this->inbox->items($person, $selected, self::PER_KIND);
        $shown = $selected === null ? array_sum($counts) : $counts[$selected->value];

        return view('livewire.work-inbox-list', [
            'items' => $items,
            'counts' => $counts,
            'kinds' => array_map(fn (string $kind): WorkInboxKind => WorkInboxKind::from($kind), array_keys($counts)),
            'total' => $shown,
            'hidden' => $shown - count($items),
        ]);
    }
}
