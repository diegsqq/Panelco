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
            // Help is currently a quick-links page; Phase 3 (P3-30) turns it back into real answers.
            ->assertSee('Help &amp; Support', false)
            ->assertSee('Upload a document')
            ->assertSee('Browse document library')
            ->assertSee('Ask Lightning')
            ->assertSee('Password and security')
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
