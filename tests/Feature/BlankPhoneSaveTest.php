<?php

namespace Tests\Feature;

use App\Livewire\EditStudentForm;
use App\Livewire\EditTeacherForm;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class BlankPhoneSaveTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_two_students_can_be_saved_without_a_phone_number(): void
    {
        $first = StudentRecord::factory()->create();
        $second = StudentRecord::factory()->create();
        $first->user->forceFill(['phone' => null])->save();
        $second->user->forceFill(['phone' => null])->save();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $first->user->fresh()])
            ->set('phone', '')
            ->set('addressLine2', 'Flat 1')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('students.show', $first->user));

        Livewire::test(EditStudentForm::class, ['student' => $second->user->fresh()])
            ->set('phone', '')
            ->set('addressLine2', 'Flat 2')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('students.show', $second->user));

        $this->assertNull($first->user->fresh()->phone);
        $this->assertNull($second->user->fresh()->phone);
        $this->assertSame('Flat 1', $first->user->fresh()->address_line_2);
        $this->assertSame('Flat 2', $second->user->fresh()->address_line_2);
    }

    public function test_a_blank_phone_already_stored_as_an_empty_string_does_not_block_another_save(): void
    {
        $holder = StudentRecord::factory()->create();
        $other = StudentRecord::factory()->create();
        DB::table('users')->where('id', $holder->user->id)->update(['phone' => '']);
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $other->user->fresh()])
            ->set('phone', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($other->user->fresh()->phone);
    }

    public function test_a_staff_member_can_be_saved_without_a_phone_number(): void
    {
        $first = User::factory()->create(['phone' => null]);
        $second = User::factory()->create(['phone' => null]);
        $first->assignRole('teacher');
        $second->assignRole('teacher');
        $this->authorized_user(['update teacher']);
        auth()->user()->assignRole('teacher');

        Livewire::test(EditTeacherForm::class, ['teacher' => $first])
            ->set('phone', '')
            ->set('name', 'First staff')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(EditTeacherForm::class, ['teacher' => $second])
            ->set('phone', '')
            ->set('name', 'Second staff')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($first->fresh()->phone);
        $this->assertNull($second->fresh()->phone);
        $this->assertSame('First staff', $first->fresh()->name);
        $this->assertSame('Second staff', $second->fresh()->name);
    }
}
