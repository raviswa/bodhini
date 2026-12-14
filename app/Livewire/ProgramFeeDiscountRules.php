<?php

namespace App\Livewire;

use App\Actions\Finance\SaveProgramFeeDiscountRule;
use App\Enums\ProgramFeeDiscountRuleKind;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Program;
use App\Models\ProgramFeeDiscountRule;
use App\Models\ProgramFeeTemplate;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProgramFeeDiscountRules extends Component
{
    use DispatchesStatusNotifications;

    public Program $program;

    #[Locked]
    public bool $canManage = false;

    /** @var list<array{id: int, name: string, detail: string}> */
    #[Locked]
    public array $rules = [];

    public bool $showForm = false;

    public string $name = '';

    public string $ruleKind = '';

    public int $value = 0;

    public ?int $templateId = null;

    public function mount(Program $program): void
    {
        Gate::authorize('view', $program);
        $this->program = $program;
        $this->canManage = auth()->user()->can('manage programme fee template');
        $this->ruleKind = ProgramFeeDiscountRuleKind::PercentBps->value;
        $this->loadRules();
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage, 403);
        $this->showForm = true;
    }

    public function save(SaveProgramFeeDiscountRule $save): void
    {
        abort_unless($this->canManage, 403);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'ruleKind' => ['required', 'string'],
            'value' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $save->create($this->program, [
                'name' => $this->name,
                'rule_kind' => $this->ruleKind,
                'value' => $this->value,
                'program_fee_template_id' => $this->templateId,
            ], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->reset(['name', 'value', 'templateId', 'showForm']);
        $this->loadRules();
        $this->notify('Discount rule saved.');
    }

    public function render()
    {
        return view('livewire.program-fee-discount-rules', [
            'kinds' => ProgramFeeDiscountRuleKind::cases(),
            'templates' => ProgramFeeTemplate::query()
                ->where('program_id', $this->program->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    private function loadRules(): void
    {
        $this->rules = ProgramFeeDiscountRule::query()
            ->where('program_id', $this->program->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (ProgramFeeDiscountRule $rule): array => [
                'id' => $rule->id,
                'name' => $rule->name,
                'detail' => $rule->rule_kind === ProgramFeeDiscountRuleKind::PercentBps
                    ? sprintf('%d bps off', $rule->value)
                    : '₹'.number_format($rule->value / 100, 2).' off',
            ])
            ->all();
    }
}
