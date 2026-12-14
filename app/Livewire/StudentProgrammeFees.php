<?php

namespace App\Livewire;

use App\Actions\Finance\ChargeProgramFee;
use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Actions\Finance\RecordStudentFeePayment;
use App\Enums\StudentFeeLedgerEntryType;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\StudentFeeBalance;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StudentProgrammeFees extends Component
{
    use DispatchesStatusNotifications;

    public User $student;

    public ?StudentRecord $studentRecord = null;

    #[Locked]
    public bool $canRecordPayment = false;

    #[Locked]
    public bool $canPostCharges = false;

    #[Locked]
    public int $owedPaise = 0;

    /** @var array<int, array{id: int, effective_on: string, type: string, description: string, amount: string}> */
    #[Locked]
    public array $entries = [];

    /** @var array<int, array{participation_id: int, label: string, templates: array<int, array{id: int, label: string}>}> */
    #[Locked]
    public array $chargeOptions = [];

    public bool $showPaymentForm = false;

    public string $paymentRupees = '';

    public string $paymentMethod = 'UPI';

    public string $paymentReference = '';

    public bool $showDiscountForm = false;

    public string $discountRupees = '';

    public string $discountDescription = '';

    public ?int $chargeParticipationId = null;

    public ?int $chargeTemplateId = null;

    public function mount(User $student, StudentFeeBalance $balances): void
    {
        Gate::authorize('view', [$student, 'student']);
        Gate::authorize('viewAny', StudentFeeLedgerEntry::class);

        $this->student = $student;
        $this->studentRecord = $student->studentRecord;
        $this->canRecordPayment = auth()->user()->can('record programme fee payment');
        $this->canPostCharges = auth()->user()->can('manage programme fee template');

        $this->reload($balances);
    }

    public function openPayment(): void
    {
        abort_unless($this->canRecordPayment, 403);
        $this->showPaymentForm = true;
    }

    public function recordPayment(RecordStudentFeePayment $recordStudentFeePayment, StudentFeeBalance $balances): void
    {
        abort_unless($this->canRecordPayment, 403);

        $this->validate([
            'paymentRupees' => ['required', 'numeric', 'min:0.01'],
            'paymentMethod' => ['required', 'string', 'max:100'],
            'paymentReference' => ['nullable', 'string', 'max:255'],
        ]);

        if ($this->studentRecord === null) {
            $this->notify('This learner is not enrolled at this campus.', 'danger');

            return;
        }

        $paise = $this->rupeesToPaise($this->paymentRupees);

        try {
            $receipt = $recordStudentFeePayment->record(
                $this->studentRecord,
                $paise,
                $this->paymentMethod,
                $this->paymentReference !== '' ? $this->paymentReference : null,
                null,
                auth()->user(),
            );
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->resetPaymentForm();
        $this->reload($balances);
        $this->notify("Payment recorded. Receipt {$receipt->receipt_number}.");
    }

    public function openDiscount(): void
    {
        abort_unless($this->canPostCharges, 403);
        $this->showDiscountForm = true;
    }

    public function postDiscount(PostStudentFeeLedgerEntry $postStudentFeeLedgerEntry, StudentFeeBalance $balances): void
    {
        abort_unless($this->canPostCharges, 403);

        $this->validate([
            'discountRupees' => ['required', 'numeric', 'min:0.01'],
            'discountDescription' => ['required', 'string', 'max:255'],
        ]);

        if ($this->studentRecord === null) {
            $this->notify('This learner is not enrolled at this campus.', 'danger');

            return;
        }

        try {
            $postStudentFeeLedgerEntry->post(
                enrollment: $this->studentRecord,
                entryType: StudentFeeLedgerEntryType::Discount,
                amountPaise: $this->rupeesToPaise($this->discountRupees),
                description: $this->discountDescription,
                actor: auth()->user(),
            );
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->resetDiscountForm();
        $this->reload($balances);
        $this->notify('Discount posted.');
    }

    public function postTemplateCharge(ChargeProgramFee $chargeProgramFee, StudentFeeBalance $balances): void
    {
        abort_unless($this->canPostCharges, 403);

        $this->validate([
            'chargeParticipationId' => ['required', 'integer'],
            'chargeTemplateId' => ['required', 'integer'],
        ]);

        if ($this->studentRecord === null) {
            return;
        }

        $participation = ProgramParticipation::query()
            ->where('student_record_id', $this->studentRecord->id)
            ->find($this->chargeParticipationId);

        $template = ProgramFeeTemplate::query()->find($this->chargeTemplateId);

        if ($participation === null || $template === null) {
            $this->notify('Choose a programme place and fee template.', 'danger');

            return;
        }

        try {
            $entry = $chargeProgramFee->charge($participation, $template, null, auth()->user());

            if ($entry === null) {
                $this->notify('Nothing to charge for that template today.', 'info');
            }
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->chargeParticipationId = null;
        $this->chargeTemplateId = null;
        $this->reload($balances);
        $this->notify('Charge posted.');
    }

    public function render()
    {
        return view('livewire.student-programme-fees');
    }

    private function reload(StudentFeeBalance $balances): void
    {
        if ($this->studentRecord === null) {
            $this->owedPaise = 0;
            $this->entries = [];
            $this->chargeOptions = [];

            return;
        }

        $this->owedPaise = $balances->owedPaise($this->studentRecord);

        $this->entries = StudentFeeLedgerEntry::query()
            ->where('student_record_id', $this->studentRecord->id)
            ->orderByDesc('effective_on')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (StudentFeeLedgerEntry $entry): array => [
                'id' => $entry->id,
                'effective_on' => $entry->effective_on->format('d M Y'),
                'type' => $entry->entry_type->label(),
                'description' => $entry->description,
                'amount' => $this->formatSignedPaise($entry->signedAmountPaise()),
            ])
            ->all();

        $this->chargeOptions = ProgramParticipation::query()
            ->where('student_record_id', $this->studentRecord->id)
            ->running()
            ->with(['program.feeTemplates' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->map(fn (ProgramParticipation $place): array => [
                'participation_id' => $place->id,
                'label' => $place->program?->name ?? 'Programme',
                'templates' => $place->program?->feeTemplates
                    ->map(fn (ProgramFeeTemplate $template): array => [
                        'id' => $template->id,
                        'label' => $template->name.' ('.$template->fee_kind->label().')',
                    ])
                    ->all() ?? [],
            ])
            ->filter(fn (array $row): bool => $row['templates'] !== [])
            ->values()
            ->all();
    }

    private function rupeesToPaise(string $rupees): int
    {
        return (int) round((float) $rupees * 100);
    }

    private function formatSignedPaise(int $paise): string
    {
        $rupees = number_format(abs($paise) / 100, 2);

        if ($paise > 0) {
            return '+₹'.$rupees;
        }

        if ($paise < 0) {
            return '−₹'.$rupees;
        }

        return '₹0.00';
    }

    private function resetPaymentForm(): void
    {
        $this->showPaymentForm = false;
        $this->paymentRupees = '';
        $this->paymentReference = '';
    }

    private function resetDiscountForm(): void
    {
        $this->showDiscountForm = false;
        $this->discountRupees = '';
        $this->discountDescription = '';
    }
}
