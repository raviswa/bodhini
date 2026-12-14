<?php

namespace App\Livewire;

use App\Services\Location\LocationCatalog;
use Livewire\Component;
use Nnjeim\World\World;

class NationalityAndStateInputFields extends Component
{
    public $country;

    public $countries;

    public $states;

    public $state;

    public $nationality;

    /**
     * Whether this component draws the nationality field.
     *
     * A screen that already has its own nationality field passes false. Two
     * fields with the same id and name confuse a reader, and the second one
     * is not bound to anything.
     */
    public bool $showNationality = true;

    protected $rules = [
        'country' => 'nullable|string',
        'state' => 'nullable|string',
    ];

    public function mount(LocationCatalog $locations): void
    {
        $names = $locations->countries()->pluck('name');

        if (filled($this->country) && !$names->contains($this->country)) {
            $names->prepend($this->country);
        }

        $this->countries = $names;
    }

    public function updatedCountry(): void
    {
        if (blank($this->country)) {
            $this->states = collect();
            $this->state = null;
            $this->dispatch('country-updated', country: null);
            $this->dispatch('state-updated', state: null);

            return;
        }

        $this->states = collect(World::countries([
            'fields' => 'states',
            'filters' => [
                'name' => $this->country,
            ],
        ])->data->pluck('states')->first());
        $this->state = null;

        $this->dispatch('country-updated', country: $this->country);
        $this->dispatch('state-updated', state: $this->state);
    }

    public function loadInitialStates(): void
    {
        if (blank($this->country)) {
            $this->states = collect();
            $this->state = null;

            $this->dispatch('country-updated', country: null);
            $this->dispatch('state-updated', state: null);

            return;
        }
        $this->states = collect(World::countries([
            'fields' => 'states',
            'filters' => [
                'name' => $this->country,
            ],
        ])->data->pluck('states')->first());
        if ($this->state !== null && !$this->states->pluck('name')->contains($this->state)) {
            $this->state = null;
        }

        $this->dispatch('country-updated', country: $this->country);
        $this->dispatch('state-updated', state: $this->state);
    }

    public function updatedState()
    {
        $this->dispatch('state-updated', state: $this->state);
    }

    public function render()
    {
        return view('livewire.nationality-and-state-input-fields');
    }
}
