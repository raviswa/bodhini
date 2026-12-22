<?php

namespace App\Livewire;

use App\Actions\Autom8\DecideStudentGuardianLeaveRequest;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\StudentGuardianLeaveRequest;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Livewire\Component;

class GuardianLeaveInbox extends Component
{
    use DispatchesStatusNotifications;

    public function boot(): void
    {
        Gate::authorize('viewAny', StudentGuardianLeaveRequest::class);
    }

    public function confirmLeave(int $requestId, DecideStudentGuardianLeaveRequest $decide): void
    {
        $this->decide($requestId, true, $decide);
    }

    public function rejectLeave(int $requestId, DecideStudentGuardianLeaveRequest $decide): void
    {
        $this->decide($requestId, false, $decide);
    }

    public function render(): ViewContract
    {
        return View::make('livewire.guardian-leave-inbox', [
            'pending' => $this->visibleRequests()
                ->where('status', StudentGuardianLeaveStatus::Pending)
                ->with(['studentRecord.user:id,name', 'assignedTeacher:id,name'])
                ->orderBy('leave_date')
                ->limit(100)
                ->get(),
            'recent' => $this->visibleRequests()
                ->where('status', '!=', StudentGuardianLeaveStatus::Pending)
                ->with(['studentRecord.user:id,name', 'assignedTeacher:id,name'])
                ->latest('updated_at')
                ->limit(20)
                ->get(),
        ]);
    }

    /**
     * @return Builder<StudentGuardianLeaveRequest>
     */
    private function visibleRequests(): Builder
    {
        $query = StudentGuardianLeaveRequest::query()->inSchool();

        if (!auth()->user()?->can('manage guardian leave')) {
            $query->where('assigned_teacher_id', auth()->id());
        }

        return $query;
    }

    private function decide(int $requestId, bool $confirm, DecideStudentGuardianLeaveRequest $decide): void
    {
        $request = StudentGuardianLeaveRequest::query()->inSchool()->findOrFail($requestId);
        Gate::authorize('decide', $request);

        try {
            $confirm ? $decide->confirm($request, auth()->user()) : $decide->reject($request, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('decision', $exception->getMessage());

            return;
        }

        $this->notify($confirm
            ? 'Absence request accepted. Days that have started are on the register; later days are written when they arrive.'
            : 'Absence request rejected.');
    }
}
