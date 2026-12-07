<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_admin_section_but_no_work_section(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('href="'.route('documents.trash').'"', false)
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('href="'.route('admin.audit-logs.index').'"', false)
            ->assertSee('href="'.route('admin.documents.retention-review').'"', false)
            ->assertSee('href="'.route('documents.storage-usage').'"', false);
    }

    public function test_employee_sees_only_what_they_may_open(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('href="'.route('documents.classification-reviews').'"', false)
            ->assertDontSee('href="'.route('documents.trash').'"', false)
            ->assertDontSee('href="'.route('admin.users.index').'"', false);
    }

    public function test_library_links_the_recycle_bin_for_managers_only(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $link = 'href="'.route('documents.trash').'"';

        $this->actingAs($manager)->get(route('documents.library'))->assertOk()->assertSee($link, false);
        $this->actingAs($employee)->get(route('documents.library'))->assertOk()->assertDontSee($link, false);
    }

    public function test_settings_and_admin_pages_use_the_main_sidebar(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        foreach (['settings.index', 'admin.users.index'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertSee('id="p3Sidebar"', false);
        }
    }

    public function test_lightning_ai_is_full_screen_with_a_way_back(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('chat.index'))
            ->assertOk()
            ->assertDontSee('id="p3Sidebar"', false)
            ->assertSee('Back to dashboard')
            ->assertSee(route('dashboard'), false);
    }

    public function test_views_never_show_the_old_product_name(): void
    {
        // Decision D-1: the product is P-ARCHIVE; "SmartDocs" is only the code project name.
        $offenders = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $text = preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s'], '', file_get_contents($file->getPathname()));
            if (str_contains($text, 'SmartDocs')) {
                $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Views still mention SmartDocs: '.implode(', ', $offenders));
    }

    public function test_views_avoid_filler_phrases(): void
    {
        // Audit P4-1: no greetings, slogans or chatbot openers in the interface.
        $banned = ['Welcome back', 'Glad to have you back', "Let's get started", 'Where should we begin', 'Everything is up to date', 'Your documents, connected', 'Click to review'];
        $offenders = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php') || str_contains($file->getPathname(), 'welcome.blade.php')) {
                continue;
            }
            $text = preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s'], '', file_get_contents($file->getPathname()));
            foreach ($banned as $phrase) {
                if (stripos($text, $phrase) !== false) {
                    $offenders[] = basename($file->getPathname()).': '.$phrase;
                }
            }
        }

        $this->assertSame([], $offenders, 'Filler phrases found: '.implode(', ', $offenders));
    }
}