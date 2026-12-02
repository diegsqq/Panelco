<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_skip_link_targets_main_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('class="skip-link" href="#main-content"', false)
            ->assertSee('<main class="hero" id="main-content" tabindex="-1">', false);
    }

    public function test_guest_sees_public_welcome_page_with_employee_login_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            // Hero benefits strip and decorative SMART/DOCS animations were removed (def772f).
            ->assertSee('Know your records.')
            ->assertSee('Trust every answer.')
            ->assertSee('Skip to main content')
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('images/logo.png', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertDontSee('~200k')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('name="description"', false);
    }

    public function test_authenticated_user_sees_welcome_page_at_root(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Know your records.')
            ->assertSee('Skip to main content');
    }

    public function test_dashboard_keeps_accessible_mobile_navigation_available(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="sidebarToggle"', false)
            ->assertSee('class="p3-skip-link" href="#main-content">Skip to main content</a>', false)
            ->assertSee('id="main-content" tabindex="-1"', false)
            ->assertSee('aria-controls="p3Sidebar"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Primary navigation"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('sidebar.inert = mobileNav.matches && !open;', false)
            ->assertSee("e.key === 'Escape'", false);

        // Reduced-motion and phone top-bar rules live in the stylesheets since Phase 1.
        $css = file_get_contents(resource_path('css/p3.css')).file_get_contents(resource_path('css/pages/home.css'));
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString('body:has(#p3Dashboard) .p3-topbar { display: flex !important; }', $css);
    }

    public function test_dashboard_has_drive_style_right_click_create_menu(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="wdContextMenu"', false)
            ->assertSee('id="wdNewFolderModal"', false)
            ->assertSee('Alt+C then F')
            ->assertSee('Alt+C then U')
            ->assertSee('Alt+C then I')
            ->assertDontSee('id="wdContextMore"', false)
            ->assertDontSee('New project')
            ->assertDontSee('Google Docs')
            ->assertDontSee('Google Sheets')
            ->assertDontSee('Google Slides')
            ->assertDontSee('Google Vids')
            ->assertDontSee('Google Forms')
            ->assertDontSee('data-wd-action="more"', false)
            ->assertDontSee('<span class="wd-ctx-label">More</span>', false)
            ->assertDontSee('Google Drawings')
            ->assertDontSee('Google My Maps')
            ->assertDontSee('Google Sites')
            ->assertDontSee('Markdown')
            ->assertDontSee('Google Apps Script')
            ->assertSee("menu.style.left = x + 'px';", false)
            ->assertSee("menu.style.top = y + 'px';", false);
    }

    public function test_production_session_cookie_defaults_to_https_only(): void
    {
        $this->assertSame(
            env('APP_ENV', 'production') === 'production',
            config('session.secure')
        );
    }

    public function test_login_password_visibility_toggle_has_accessible_state(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="pwToggle" aria-label="Show password" aria-controls="password" aria-pressed="false"', false)
            ->assertSee('toggle.setAttribute(\'aria-pressed\', show ? \'true\' : \'false\');', false)
            ->assertSee('<i class="bi bi-eye" aria-hidden="true"></i>', false);
    }
}
