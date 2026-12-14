<?php

namespace App\Livewire;

use App\Actions\Cohort\SaveProgram;
use App\Enums\ProgramType;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Services\Programmes\ProgrammeTypeAvailability;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Open a preschool, daycare, enrichment, or tuition programme.
 */
class CreateProgramForm extends Component
{
    public string $name = '';

    public string $type = '';

    public string $description = '';

    public function mount(ProgrammeTypeAvailability $types): void
    {
        Gate::authorize('create', Program::class);

        $enabled = $types->enabledTypes();
        $this->type = ($enabled[0] ?? ProgramType::Enrichment)->value;
    }

    public function save(SaveProgram $saveProgram, ProgrammeTypeAvailability $types): void
    {
        Gate::authorize('create', Program::class);

        $this->name = trim($this->name);
        $this->description = trim($this->description);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(ProgramType::class), Rule::in(array_map(fn (ProgramType $type): string => $type->value, $types->enabledTypes()))],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [], ['type' => 'kind']);

        try {
            $program = $saveProgram->create([
                'name' => $this->name,
                'type' => $this->type,
                'description' => $this->description === '' ? null : $this->description,
            ], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('name', $exception->getMessage());

            return;
        }

        session()->flash('success', 'The programme was opened.');
        $this->redirectRoute('programs.show', $program);
    }

    public function render(ProgrammeTypeAvailability $types): View
    {
        return view('livewire.create-program-form', ['types' => $types->enabledTypes()]);
    }
}
