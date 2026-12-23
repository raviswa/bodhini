<?php

namespace App\Livewire;

use App\Actions\School\SaveSchoolAppearance;
use App\Enums\SchoolAppearance as Appearance;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Let a school choose the light or dark appearance for the whole app.
 */
class SchoolAppearance extends Component
{
    public string $appearance = 'dark';

    public function mount(): void
    {
        $school = current_school();
        Gate::authorize('update', $school);

        $this->appearance = $school->chosenAppearance()->value;
    }

    public function save(SaveSchoolAppearance $save): void
    {
        $school = current_school();
        Gate::authorize('update', $school);

        $this->validate([
            'appearance' => ['required', Rule::enum(Appearance::class)],
        ]);

        $appearance = Appearance::from($this->appearance);
        $save->save($school, $appearance, auth()->user());

        $this->dispatch('school-appearance-saved', appearance: $appearance->value);

        session()->flash('success', 'The app now uses the '.strtolower($appearance->label()).' theme for this school.');
    }

    public function render(): View
    {
        return view('livewire.school-appearance', [
            'appearances' => Appearance::cases(),
        ]);
    }
}
