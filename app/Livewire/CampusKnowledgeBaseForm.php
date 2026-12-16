<?php

namespace App\Livewire;

use App\Actions\Autom8\SyncCampusKnowledgeBaseToAutom8;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\CampusKnowledgeBase;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Livewire\Component;

class CampusKnowledgeBaseForm extends Component
{
    use DispatchesStatusNotifications;

    public string $faqText = '';

    public string $brochureMarkdown = '';

    public function boot(): void
    {
        Gate::authorize('manage whatsapp knowledge base');
    }

    public function mount(): void
    {
        $knowledgeBase = CampusKnowledgeBase::query()->inSchool()->first();

        $this->faqText = $knowledgeBase?->faqText() ?? '';
        $this->brochureMarkdown = $knowledgeBase?->brochure_markdown ?? '';
    }

    public function sync(SyncCampusKnowledgeBaseToAutom8 $sync): void
    {
        $validated = $this->validate([
            'faqText' => ['required', 'string', 'max:20000'],
            'brochureMarkdown' => ['nullable', 'string', 'max:20000'],
        ], [], [
            'faqText' => 'FAQ',
            'brochureMarkdown' => 'brochure text',
        ]);

        $entries = CampusKnowledgeBase::parseFaqText($validated['faqText']);

        if ($entries === []) {
            $this->addError('faqText', 'Write at least one question with an answer under it.');

            return;
        }

        $school = current_school();

        if ($school === null) {
            $this->addError('faqText', 'Choose a campus first.');

            return;
        }

        try {
            $sync->sync($school, $entries, $validated['brochureMarkdown'] ?: null, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('sync', $exception->getMessage());

            return;
        }

        $this->notify('FAQ saved and sent to the WhatsApp assistant.');
    }

    public function render(): ViewContract
    {
        return View::make('livewire.campus-knowledge-base-form', [
            'lastSyncedAt' => CampusKnowledgeBase::query()->inSchool()->value('last_synced_at'),
        ]);
    }
}
