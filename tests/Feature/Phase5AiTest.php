<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Department;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\NullAiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5AiTest extends TestCase
{
    use RefreshDatabase;

    private function makeTxt(User $uploader, string $text): Document
    {
        Storage::fake('private');
        Storage::disk('private')->put('documents/r.txt', $text);

        return Document::create([
            'uploaded_by' => $uploader->id,
            'original_filename' => 'r.txt',
            'storage_path' => 'documents/r.txt',
            'mime_type' => 'text/plain',
            'file_size' => strlen($text),
            'processing_status' => 'pending',
        ]);
    }

    public function test_rule_suggestion_without_ai(): void
    {
        $this->seed();
        app()->instance(AiProvider::class, new NullAiProvider());
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $doc = $this->makeTxt($emp, 'Preventive maintenance schedule transformer inspection crew assigned');

        app()->call([new ProcessDocument($doc->id), 'handle']);

        $doc->refresh();
        $this->assertEquals('completed', $doc->processing_status);
        $this->assertNull($doc->summary);
        $this->assertNull($doc->classification_confidence);
        $this->assertEquals('Maintenance Reports', $doc->suggestedCategory->name);
        $this->assertStringContainsString('maintenance', strtolower($doc->suggested_category_reason));
        $this->assertNull($doc->category_id);
    }

    public function test_manager_can_approve_employee_cannot(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $manager = User::where('email', 'manager@panelco3.local')->first();
        $doc = $this->makeTxt($emp, 'Some plain content');
        $cat = DocumentCategory::where('name', 'Memorandum')->first();

        $this->actingAs($emp)->post(route('documents.approve', $doc), ['category_id' => $cat->id])->assertForbidden();

        $this->actingAs($manager)->post(route('documents.approve', $doc), ['category_id' => $cat->id])->assertRedirect();
        $doc->refresh();
        $this->assertEquals($cat->id, $doc->category_id);
        $this->assertSame('approved', $doc->classification_review_status);
        $this->assertEquals($manager->id, $doc->classification_reviewed_by);
        $this->assertNull($doc->approved_at);
    }

    public function test_manager_can_correct_and_approve_category_and_department_suggestions(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $manager = User::where('email', 'manager@panelco3.local')->firstOrFail();
        $suggestedCategory = DocumentCategory::where('name', 'Maintenance Reports')->firstOrFail();
        $correctedCategory = DocumentCategory::where('name', 'Memorandum')->firstOrFail();
        $suggestedDepartment = Department::where('name', 'Administration')->firstOrFail();
        $targetDepartment = Department::where('name', 'ISD')->firstOrFail();
        $document = $this->makeTxt($employee, 'Classification review test');
        $document->update([
            'suggested_category_id' => $suggestedCategory->id,
            'suggested_department_id' => $suggestedDepartment->id,
            'classification_confidence' => 0.82,
            'department_classification_confidence' => 0.75,
            'suggested_category_reason' => 'AI model recommendation based on extracted document text.',
            'suggested_department_reason' => 'Matched department keywords in extracted text: records',
        ]);

        $this->actingAs($manager)->post(route('documents.approve', $document), [
            'category_id' => $correctedCategory->id,
            'department_id' => $targetDepartment->id,
            'review_note' => 'Verified against the document contents.',
        ])->assertRedirect();

        $document->refresh();
        $this->assertSame($correctedCategory->id, $document->category_id);
        $this->assertSame($targetDepartment->id, $document->department_id);
        $this->assertSame('approved', $document->classification_review_status);
        $this->assertSame($manager->id, $document->classification_reviewed_by);
        $this->assertSame('Verified against the document contents.', $document->classification_review_note);
        $this->assertNotEmpty($document->suggested_category_reason);
        $this->assertNotEmpty($document->suggested_department_reason);
        $this->assertSame(
            $suggestedCategory->id,
            AuditLog::where('action', 'document.classification_approved')
                ->where('entity_id', $document->id)->firstOrFail()->metadata['suggested_category_id']
        );
    }

    public function test_manager_cannot_assign_a_document_to_an_inaccessible_department(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $manager = User::where('email', 'manager@panelco3.local')->firstOrFail();
        $category = DocumentCategory::firstOrFail();
        $outsideDepartment = Department::create(['name' => 'Restricted Department']);
        $document = $this->makeTxt($employee, 'Classification review test');
        $document->update(['department_id' => $employee->department_id]);
        $document->update(['suggested_category_id' => $category->id]);

        $this->actingAs($manager)->post(route('documents.approve', $document), [
            'category_id' => $category->id,
            'department_id' => $outsideDepartment->id,
        ])->assertSessionHasErrors('department_id');

        $this->assertSame('pending', $document->fresh()->classification_review_status);
        $this->assertSame($employee->department_id, $document->fresh()->department_id);
    }

    public function test_manager_can_reject_suggestions_and_rejection_is_audited(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $manager = User::where('email', 'manager@panelco3.local')->firstOrFail();
        $category = DocumentCategory::firstOrFail();
        $document = $this->makeTxt($employee, 'Classification review test');
        $document->update([
            'suggested_category_id' => $category->id,
            'classification_confidence' => 0.61,
        ]);

        $this->actingAs($manager)->post(route('documents.reject-classification', $document), [
            'review_note' => 'The suggested category does not match the document.',
        ])->assertRedirect();

        $document->refresh();
        $this->assertSame('rejected', $document->classification_review_status);
        $this->assertSame($manager->id, $document->classification_reviewed_by);
        $this->assertSame('The suggested category does not match the document.', $document->classification_review_note);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document.classification_rejected',
            'entity_id' => $document->id,
        ]);

        $this->actingAs($employee)
            ->post(route('documents.reject-classification', $document))
            ->assertForbidden();
    }

    public function test_editor_page_loads_for_authorized_and_owner_users(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $manager = User::where('email', 'manager@panelco3.local')->firstOrFail();
        $category = DocumentCategory::firstOrFail();
        $document = $this->makeTxt($employee, 'Classification review test');
        $document->update(['suggested_category_id' => $category->id]);

        $this->actingAs($manager)->get(route('documents.preview', $document))->assertOk();
        $this->actingAs($employee)->get(route('documents.preview', $document))->assertOk();
    }

    public function test_null_provider_reports_unavailable(): void
    {
        $provider = new NullAiProvider();
        $this->assertFalse($provider->available());
        $this->assertNull($provider->analyze('anything'));
        $this->assertNull($provider->classify('anything', ['Memorandums']));
    }

    public function test_unmatched_text_gets_no_category_suggestion(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        Storage::fake('private');
        Storage::disk('private')->put('documents/r.txt', 'Xylophone quantum zebra absolutelynothingmatcheshere');

        $doc = Document::create([
            'uploaded_by' => $emp->id,
            'original_filename' => 'r.txt',
            'storage_path' => 'documents/r.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
            'processing_status' => 'pending',
        ]);

        app()->call([new ProcessDocument($doc->id), 'handle']);

        $doc->refresh();
        $this->assertEquals('completed', $doc->processing_status);
        // The folder taxonomy (c5e1009) has no catch-all "Other Documents" folder; unmatched text gets no suggestion.
        $this->assertNull($doc->suggested_category_id);
        $this->assertNull($doc->category_id);
    }

    public function test_classification_review_queue_is_manager_only_and_scoped_to_actionable_suggestions(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $manager = User::where('email', 'manager@panelco3.local')->firstOrFail();
        $category = DocumentCategory::firstOrFail();
        $visible = $this->createReviewDocument($employee, [
            'title' => 'Visible classification suggestion',
            'access_level' => 'all_employees',
            'suggested_category_id' => $category->id,
            'classification_review_status' => 'pending',
        ]);
        $visibleDepartmentSuggestion = $this->createReviewDocument($employee, [
            'title' => 'Visible department suggestion',
            'access_level' => 'all_employees',
            'suggested_department_id' => $employee->department_id,
            'classification_review_status' => 'pending',
        ]);
        $this->createReviewDocument($employee, [
            'title' => 'No suggestion to review',
            'access_level' => 'all_employees',
            'classification_review_status' => 'pending',
        ]);
        $this->createReviewDocument($employee, [
            'title' => 'Already reviewed classification',
            'access_level' => 'all_employees',
            'suggested_category_id' => $category->id,
            'classification_review_status' => 'approved',
        ]);
        $this->createReviewDocument($employee, [
            'title' => 'Unprocessed classification',
            'access_level' => 'all_employees',
            'suggested_category_id' => $category->id,
            'processing_status' => 'processing',
            'classification_review_status' => 'pending',
        ]);
        $restrictedUploader = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $restrictedDepartment = Department::create(['name' => 'Private Classification Review']);
        $this->createReviewDocument($restrictedUploader, [
            'title' => 'Restricted classification suggestion',
            'department_id' => $restrictedDepartment->id,
            'suggested_category_id' => $category->id,
            'classification_review_status' => 'pending',
        ]);

        $this->actingAs($employee)->get(route('documents.classification-reviews'))
            ->assertForbidden();

        $response = $this->actingAs($manager)->get(route('documents.classification-reviews'));
        $response
            ->assertOk()
            ->assertSee('Review queue')
            ->assertSee('Visible classification suggestion')
            ->assertSee('Visible department suggestion')
            ->assertDontSee('No suggestion to review')
            ->assertDontSee('Already reviewed classification')
            ->assertDontSee('Unprocessed classification')
            ->assertDontSee('Restricted classification suggestion');
        $this->assertSame(
            [$visible->id, $visibleDepartmentSuggestion->id],
            $response->viewData('documents')->pluck('id')->all()
        );
    }

    private function createReviewDocument(User $uploader, array $attributes = []): Document
    {
        return Document::create(array_merge([
            'uploaded_by' => $uploader->id,
            'original_filename' => 'review-document.pdf',
            'storage_path' => 'documents/review-document.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 64,
            'processing_status' => 'completed',
        ], $attributes));
    }
}
