<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_scopes_documents_categories_and_conversations_by_role(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@panelco3.local')->firstOrFail();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $anotherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        // The seeder already creates "Employee Records" in the folder structure.
        $employeeCategory = DocumentCategory::firstOrCreate(['name' => 'Employee Records']);
        $suggestedCategory = DocumentCategory::create(['name' => 'Suggested Records']);
        // Folders are listed by their own access level (2026-11-27); a private admin folder must stay hidden.
        $adminCategory = DocumentCategory::create(['name' => 'Admin Records', 'access_level' => 'private', 'created_by' => $admin->id]);

        $this->createDocument($employee, 'Employee record', [
            'category_id' => $employeeCategory->id,
        ]);
        $this->createDocument($employee, 'Suggested record', [
            'suggested_category_id' => $suggestedCategory->id,
        ]);
        $this->createDocument($admin, 'Admin record', [
            'category_id' => $adminCategory->id,
        ]);
        $this->createDocument($anotherEmployee, 'Other employee record');

        Conversation::create(['user_id' => $employee->id, 'title' => 'Employee private chat']);
        Conversation::create(['user_id' => $admin->id, 'title' => 'Admin private chat']);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Employee Records')
            ->assertSee('Suggested Records')
            ->assertDontSee('Admin Records');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Employee Records')
            ->assertSee('Suggested Records')
            ->assertSee('Admin Records');
    }

    public function test_upload_trend_and_document_activity_follow_dashboard_document_visibility(): void
    {
        $this->seed();
        $this->travelTo(now()->setDate(2026, 11, 5)->startOfDay());
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $otherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $currentMonthDocument = $this->createDocument($employee, 'November employee report', [
            'created_at' => now()->subDays(2),
        ]);
        $previousMonthDocument = $this->createDocument($employee, 'October employee report', [
        ]);
        Document::whereKey($previousMonthDocument->id)->update([
            'created_at' => now()->subMonthNoOverflow()->startOfMonth()->addDays(3),
        ]);
        $previousMonthDocument->refresh();
        $restrictedDocument = $this->createDocument($otherEmployee, 'Private activity document', [
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $employee->id,
            'action' => 'document.uploaded',
            'entity_type' => Document::class,
            'entity_id' => $currentMonthDocument->id,
        ]);
        AuditLog::create([
            'user_id' => $otherEmployee->id,
            'action' => 'document.uploaded',
            'entity_type' => Document::class,
            'entity_id' => $restrictedDocument->id,
        ]);
        AuditLog::create([
            'user_id' => $employee->id,
            'action' => 'user.password_changed',
            'entity_type' => User::class,
            'entity_id' => $employee->id,
            'metadata' => ['secret' => 'must not appear on dashboard'],
        ]);

        $response = $this->actingAs($employee)->get(route('dashboard'));
        $response
            ->assertOk()
            // The "Recent document activity" panel was replaced by the Recent files list in the dashboard redesign.
            ->assertSee('November employee report')
            ->assertDontSee('Private activity document')
            ->assertDontSee('must not appear on dashboard');

        $this->assertSame(
            [0, 0, 0, 0, 1, 1],
            $response->viewData('monthlyUploads')->pluck('count')->all()
        );

        $this->travelBack();
    }

    public function test_most_accessed_documents_counts_successful_access_events_with_visibility_scope(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@panelco3.local')->firstOrFail();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $otherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $visibleDocument = $this->createDocument($employee, 'Popular employee document');
        $hiddenDocument = $this->createDocument($otherEmployee, 'Private popular document');

        foreach ([
            ['document' => $visibleDocument, 'action' => 'document.viewed'],
            ['document' => $visibleDocument, 'action' => 'document.downloaded'],
            ['document' => $visibleDocument, 'action' => 'document.version_downloaded'],
            ['document' => $visibleDocument, 'action' => 'document.viewed'],
            ['document' => $hiddenDocument, 'action' => 'document.viewed'],
            ['document' => $visibleDocument, 'action' => 'document.uploaded'],
        ] as $event) {
            AuditLog::create([
                'action' => $event['action'],
                'entity_type' => Document::class,
                'entity_id' => $event['document']->id,
            ]);
        }

        $employeeResponse = $this->actingAs($employee)->get(route('dashboard'));
        $employeeResponse
            ->assertOk()
            ->assertSee('Popular employee document')
            ->assertDontSee('Private popular document');
        $this->assertSame(
            [['document' => $visibleDocument->id, 'access_count' => 4]],
            $employeeResponse->viewData('mostAccessedDocuments')
                ->map(fn (array $item) => [
                    'document' => $item['document']->id,
                    'access_count' => $item['access_count'],
                ])
                ->all()
        );

        $adminResponse = $this->actingAs($admin)->get(route('dashboard'));
        $this->assertSame(
            ['Popular employee document', 'Private popular document'],
            $adminResponse->viewData('mostAccessedDocuments')
                ->pluck('document.title')
                ->all()
        );
    }

    public function test_dashboard_has_no_pending_approvals_section(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@panelco3.local')->firstOrFail();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pending approval')
            ->assertViewMissing('pendingApprovals')
            ->assertViewMissing('pendingApprovalCount');
    }

    public function test_workflow_routes_are_gone(): void
    {
        $this->assertFalse(Route::has('documents.workflow-approve'));
        $this->assertFalse(Route::has('documents.approve-document'));
        $this->assertTrue(Route::has('documents.workflow-comment'));
    }

    public function test_pending_classification_review_preview_is_manager_scoped_and_excludes_empty_suggestions(): void
    {
        $this->seed();
        $category = DocumentCategory::create(['name' => 'Suggested Category']);
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $uploader = User::factory()->create();
        $visible = $this->createDocument($uploader, 'Review visible suggestion', [
            'access_level' => 'all_employees',
            'suggested_category_id' => $category->id,
            'classification_review_status' => 'pending',
        ]);
        $this->createDocument($uploader, 'Private uploader suggestion', [
            'suggested_category_id' => $category->id,
            'classification_review_status' => 'pending',
        ]);
        $this->createDocument($uploader, 'No classification suggestion', [
            'access_level' => 'all_employees',
            'classification_review_status' => 'pending',
        ]);
        $this->createDocument($uploader, 'Already reviewed suggestion', [
            'access_level' => 'all_employees',
            'suggested_category_id' => $category->id,
            'classification_review_status' => 'approved',
        ]);
        $this->createDocument($uploader, 'Unprocessed suggestion', [
            'access_level' => 'all_employees',
            'suggested_category_id' => $category->id,
            'processing_status' => 'processing',
            'classification_review_status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->get(route('dashboard'));
        $response
            ->assertOk()
            ->assertDontSee('Private uploader suggestion');
        // The other shared documents appear in "Shared with me", so the review list is checked through view data.
        $this->assertSame(1, $response->viewData('pendingClassificationReviewCount'));
        $this->assertSame(
            [$visible->id],
            $response->viewData('pendingClassificationReviews')->pluck('id')->all()
        );

        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $employeeResponse = $this->actingAs($employee)->get(route('dashboard'));
        $employeeResponse->assertOk()->assertDontSee('Classification suggestions to review');
        $this->assertSame(0, $employeeResponse->viewData('pendingClassificationReviewCount'));
    }

    private function createDocument(User $uploader, string $title, array $attributes = []): Document
    {
        return Document::create(array_merge([
            'uploaded_by' => $uploader->id,
            'title' => $title,
            'original_filename' => $title.'.txt',
            'storage_path' => 'documents/'.str_replace(' ', '-', strtolower($title)).'.txt',
            'mime_type' => 'text/plain',
            'file_size' => 100,
            'processing_status' => 'completed',
        ], $attributes));
    }
}
