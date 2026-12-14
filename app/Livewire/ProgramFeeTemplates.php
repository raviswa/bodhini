<?php

namespace App\Livewire;

use App\Actions\Finance\SaveProgramFeeTemplate;
use App\Enums\ProgramFeeKind;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Program;
use App\Models\ProgramFeeTemplate;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProgramFeeTemplates extends Component
{
    use DispatchesStatusNotifications;

    public Program $program;

    #[Locked]
    public bool $canManage = false;

    /** @var list<array{id: int, name: string, kind: string, amount: string}> */
    #[Locked]
    public array $templates = [];

    public bool $showForm = false;

    public string $name = '';

    public string $feeKind = '';

    public int $amountPaise = 0;

    public int $hourlyRatePaise = 0;

    public int $includedMinutes = 480;

    public int $graceMinutes = 15;

    public int $sessionsPerPack = 10;

    public int $termBillMonth = 4;

    public function mount(Program $program): void
    {
        Gate::authorize('view', $program);
        $this->program = $program;
        $this->canManage = Gate::allows('create', ProgramFeeTemplate::class);
        $this->feeKind = ProgramFeeKind::RecurringMonthly->value;
        $this->loadTemplates();
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage, 403);
        $this->showForm = true;
    }

    public function save(SaveProgramFeeTemplate $saveProgramFeeTemplate): void
    {
        abort_unless($this->canManage, 403);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'feeKind' => ['required', 'string'],
            'amountPaise' => ['integer', 'min:0'],
            'hourlyRatePaise' => ['integer', 'min:0'],
        ]);

        $kind = ProgramFeeKind::from($this->feeKind);

        $attributes = [
            'name' => $this->name,
            'fee_kind' => $kind,
            'amount_paise' => $this->amountPaise,
            'sessions_per_pack' => $kind === ProgramFeeKind::SessionPack ? $this->sessionsPerPack : null,
            'term_bill_month' => $kind === ProgramFeeKind::Term ? $this->termBillMonth : null,
            'hourly_rate_paise' => $kind === ProgramFeeKind::HourlyExtended ? $this->hourlyRatePaise : null,
            'included_minutes_per_day' => $kind === ProgramFeeKind::HourlyExtended ? $this->includedMinutes : null,
            'grace_minutes' => $this->graceMinutes,
        ];

        try {
            $saveProgramFeeTemplate->create($this->program, $attributes, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->reset(['name', 'amountPaise', 'hourlyRatePaise', 'showForm']);
        $this->loadTemplates();
        $this->notify('Fee template saved.');
    }

    public function render()
    {
        return view('livewire.program-fee-templates');
    }

    private function loadTemplates(): void
    {
        $this->templates = $this->program->feeTemplates()
            ->orderBy('name')
            ->get()
            ->map(fn (ProgramFeeTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'kind' => $template->fee_kind->label(),
                'amount' => $template->fee_kind === ProgramFeeKind::HourlyExtended
                    ? number_format(($template->hourly_rate_paise ?? 0) / 100, 2).' / hr'
                    : '₹'.number_format($template->amount_paise / 100, 2),
            ])
            ->all();
    }
}
