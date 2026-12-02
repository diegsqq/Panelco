<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_help_guide_from_navigation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('help'))
            ->assertOk()
            // Help answers common questions (audit P3-30).
            ->assertSee('How do I upload a document or a whole folder?')
            ->assertSee('Who can see my document?')
            ->assertSee('What can Lightning AI answer?')
            ->assertSee('Privacy and security')
            ->assertSee('href="'.route('documents.upload').'"', false)
            ->assertSee('href="'.route('documents.library').'"', false)
            ->assertSee('href="'.route('chat.index').'"', false)
            ->assertSee('href="'.route('help').'"', false);
    }

    public function test_guest_must_sign_in_to_open_help_guide(): void
    {
        $this->get(route('help'))
            ->assertRedirect(route('login'));
    }
}
