<?php

namespace Tests\Feature\Auth;

use App\Livewire\Components\Profile\UpdatePasswordForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function submit(User $user, string $currentPassword)
    {
        return Livewire::actingAs($user)
            ->test(UpdatePasswordForm::class)
            ->fillForm([
                'Current password' => $currentPassword,
                'password' => 'new-password',
                'passwordConfirmation' => 'new-password',
            ])
            ->callFormComponentAction(str(__('profile.update_passport_form.title'))->slug()->toString(), 'save');
    }

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->submit($user, 'password');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $this->submit($user, 'wrong-password')->assertHasErrors(['data.Current password']);

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
