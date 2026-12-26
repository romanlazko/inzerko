<?php

namespace Tests\Feature;

use App\Livewire\Components\Profile\DeleteProfileAction;
use App\Livewire\Components\Profile\UpdateProfileInformationForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profile')
            ->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(UpdateProfileInformationForm::class)
            ->callAction('editProfile', ['name' => 'Test User', 'email' => 'test@example.com'])
            ->assertHasNoActionErrors();

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(UpdateProfileInformationForm::class)
            ->callAction('editProfile', ['name' => 'Test User', 'email' => $user->email])
            ->assertHasNoActionErrors();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(DeleteProfileAction::class)
            ->callAction('deleteProfile', ['password' => 'password'])
            ->assertHasNoActionErrors();

        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(DeleteProfileAction::class)
            ->callAction('deleteProfile', ['password' => 'wrong-password'])
            ->assertHasActionErrors(['password']);

        $this->assertNotSoftDeleted($user);
    }
}
