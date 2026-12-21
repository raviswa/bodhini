<div class="space-y-6">
    <x-display-validation-errors />

    <div wire:loading class="text-sm text-muted-foreground">Updating students...</div>

    <div wire:key="{{ $id }}-{{ $this->tableRevision }}">
        <april:data-table
            id="{{ $id }}"
            :data="$data"
            :columns="$columns"
            :pagination="$pagination"
            :per-page-options="$perPageOptions"
            row-key="{{ $rowKey }}"
            :searchable="$searchable"
            :selectable="$canDeleteStudents"
            @query-change="$wire.updateTable($event.detail)"
        >
            @if ($canDeleteStudents)
                <slot:toolbar>
                    <april:button
                        type="button"
                        variant="outline"
                        class="h-11 shrink-0 select-none text-destructive"
                        x-bind:disabled="selected.length === 0"
                        x-on:click="selected.length > 0 && window.confirm('Delete ' + selected.length + ' selected students? Their invoices and results stay.') && $wire.deleteSelectedStudents(selected)"
                        wire:loading.attr="disabled"
                        wire:target="deleteSelectedStudents"
                    >
                        Delete selected
                    </april:button>
                </slot:toolbar>
            @endif

            <slot:empty>
                <div class="space-y-1">
                    @if ($readsAsGuardian)
                        <p class="font-medium text-foreground">No learners linked to you here</p>
                        <p>Ask the school office to link your children to your account.</p>
                    @else
                        <p class="font-medium text-foreground">No students yet</p>
                        <p>Add the first student record for this school.</p>
                    @endif
                </div>
            </slot:empty>

            <slot:cell-student-record-status>
                <span class="capitalize" x-text="row.student_record?.status ?? ''"></span>
            </slot:cell-student-record-status>

            <slot:cell-account-status>
                <span class="capitalize" x-text="row.account_status ?? ''"></span>
            </slot:cell-account-status>

            <slot:actions>
    <x-table-actions :items="array_filter([
        ['label' => 'View student', 'icon' => 'eye', 'url' => 'view_url'],
        $canManageStudents ? ['label' => 'Manage student', 'icon' => 'pencil', 'url' => 'manage_url'] : null,
        $canDeleteStudents ? ['label' => 'Delete student', 'icon' => 'trash-2', 'method' => 'deleteStudent', 'type' => 'action', 'confirm' => 'Delete :name? Their invoices and results stay.', 'names' => 'row.name'] : null,
    ])" />
</slot:actions>
        </april:data-table>
    </div>
</div>
