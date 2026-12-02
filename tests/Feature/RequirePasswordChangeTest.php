<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequirePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_on_temporary_password_is_sent_to_security_settings(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('settings.security'));
        $this->actingAs($user)->get(route('settings.security'))->assertOk();
    }

    public function test_changing_password_clears_the_requirement(): void
    {
        $user = User::factory()->create(['must_change_password' => true, 'password' => 'Old-Passw0rd!x']);

        $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'Old-Passw0rd!x',
            'password' => 'New-Passw0rd!xy',
            'password_confirmation' => 'New-Passw0rd!xy',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_reset_status_page_never_shows_the_default_password(): void
    {
        $this->get(route('password.reset.request'))
            ->assertOk()
            ->assertDontSee('P@55w0rd');
    }
}
