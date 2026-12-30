<?php

namespace App\Livewire;

use App\Enums\WorkInboxKind;
use App\Services\Inbox\WorkInbox;
use Illuminate\View\View;
use Livewire\Component;

/**
 * A short count on the dashboard of what waits in the inbox.
 */
class WorkInboxSummary extends Component
{
    public function render(WorkInbox $inbox): View
    {
        $counts = array_filter($inbox->counts(auth()->user()));
        $rows = [];

        foreach ($counts as $kind => $count) {
            $rows[] = [
                'key' => $kind,
                'label' => WorkInboxKind::from($kind)->label(),
                'count' => $count,
                'url' => route('inbox.index', ['kind' => $kind]),
            ];
        }

        return view('livewire.work-inbox-summary', [
            'rows' => $rows,
            'total' => array_sum($counts),
        ]);
    }
}
