<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocument;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentVersionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_replacing_a_document_preserves_the_old_file_and_queues_the_new_version(): void
    {
        $this->seed();
        Storage::fake('private');
        Queue::fake();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $oldContents = 'The previous document version.';
        $newContents = 'The replacement document version.';
        Storage::disk('private')->put('documents/old.txt', $oldContents);
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'title' => 'Versioned report',
            'original_filename' => 'report-v1.txt',
            'storage_path' => 'documents/old.txt',
            'file_hash' => hash('sha256', $oldContents),
            'mime_type' => 'text/plain',
            'file_size' => strlen($oldContents),
            'processing_status' => 'completed',
            'extracted_text' => 'Old extracted text',
            'summary' => 'Old summary',
            'keywords' => 'old, content',
            'classification_review_status' => 'approved',
        ]);
        DocumentChunk::create([
            'document_id' => $document->id,
            'chunk_index' => 0,
            'content' => 'Old indexed content',
        ]);

        $this->actingAs($employee)->put(route('documents.update', $document), [
            'file' => UploadedFile::fake()->createWithContent('report-v2.pdf', $newContents),
            'title' => 'Versioned report',
        ])->assertRedirect(route('documents.preview', $document));

        $document->refresh();
        $version = DocumentVersion::where('document_id', $document->id)->firstOrFail();

        $this->assertSame(1, $version->version_number);
        $this->assertSame($employee->id, $version->uploaded_by);
        $this->assertSame('report-v1.txt', $version->original_filename);
        $this->assertSame('documents/old.txt', $version->storage_path);
        $this->assertSame(2, $document->version_number);
        $this->assertSame($employee->id, $document->current_version_uploaded_by);
        $this->assertSame('report-v2.pdf', $document->original_filename);
        $this->assertSame(hash('sha256', $newContents), $document->file_hash);
        $this->assertSame('pending', $document->processing_status);
        $this->assertNull($document->extracted_text);
        $this->assertNull($document->summary);
        $this->assertSame('pending', $document->classification_review_status);
        $this->assertSame(0, $document->chunks()->count());
        Storage::disk('private')->assertExists('documents/old.txt');
        Storage::disk('private')->assertExists($document->storage_path);
        Queue::assertPushed(ProcessDocument::class, 1);
        $this->assertTrue(AuditLog::where('action', 'document.version_uploaded')
            ->where('entity_id', $document->id)->exists());

        $this->get(route('documents.preview', $document))->assertOk();
    }

    public function test_old_in_browser_editor_link_redirects_to_the_edit_page(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();

        $this->actingAs($employee)
            ->get('/library/78/content/edit')
            ->assertRedirect('/library/78/edit');
    }

    public function test_identical_current_file_is_not_added_as_a_new_version(): void
    {
        $this->seed();
        Storage::fake('private');
        Queue::fake();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $contents = 'Do not version identical content.';
        Storage::disk('private')->put('documents/current.txt', $contents);
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'original_filename' => 'current.txt',
            'storage_path' => 'documents/current.txt',
            'file_hash' => hash('sha256', $contents),
            'mime_type' => 'text/plain',
            'file_size' => strlen($contents),
            'processing_status' => 'completed',
        ]);

        $this->actingAs($employee)->put(route('documents.update', $document), [
            'file' => UploadedFile::fake()->createWithContent('copy.pdf', $contents),
        ])->assertRedirect()
            ->assertSessionHas('status', 'Document updated.');

        $this->assertSame(1, $document->fresh()->version_number);
        $this->assertSame(0, DocumentVersion::count());
        Queue::assertNothingPushed();
    }

    public function test_an_existing_historical_file_cannot_be_added_as_a_duplicate_version(): void
    {
        $this->seed();
        Storage::fake('private');
        Queue::fake();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $oldContents = 'Already stored as an earlier version.';
        $currentContents = 'Current version contents.';
        Storage::disk('private')->put('documents/history.txt', $oldContents);
        Storage::disk('private')->put('documents/current.txt', $currentContents);
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'original_filename' => 'current.txt',
            'storage_path' => 'documents/current.txt',
            'file_hash' => hash('sha256', $currentContents),
            'mime_type' => 'text/plain',
            'file_size' => strlen($currentContents),
            'processing_status' => 'completed',
            'version_number' => 2,
        ]);
        DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'uploaded_by' => $employee->id,
            'original_filename' => 'history.txt',
            'storage_path' => 'documents/history.txt',
            'file_hash' => hash('sha256', $oldContents),
            'mime_type' => 'text/plain',
            'file_size' => strlen($oldContents),
        ]);

        $this->actingAs($employee)->put(route('documents.update', $document), [
            'file' => UploadedFile::fake()->createWithContent('duplicate.pdf', $oldContents),
        ])->assertSessionHasErrors('file');

        $this->assertSame(2, $document->fresh()->version_number);
        $this->assertSame(1, DocumentVersion::where('document_id', $document->id)->count());
        Queue::assertNothingPushed();
    }

    public function test_deleting_a_document_keeps_its_stored_version_files_for_recovery(): void
    {
        $this->seed();
        Storage::fake('private');
        $admin = User::where('email', 'admin@panelco3.local')->firstOrFail();
        $document = Document::create([
            'uploaded_by' => $admin->id,
            'original_filename' => 'current.txt',
            'storage_path' => 'documents/current.txt',
            'mime_type' => 'text/plain',
            'file_size' => 7,
            'processing_status' => 'completed',
        ]);
        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'uploaded_by' => $admin->id,
            'original_filename' => 'previous.txt',
            'storage_path' => 'documents/previous.txt',
            'mime_type' => 'text/plain',
            'file_size' => 8,
        ]);
        Storage::disk('private')->put($document->storage_path, 'current');
        Storage::disk('private')->put($version->storage_path, 'previous');

        $this->actingAs($admin)->delete(route('documents.destroy', $document))
            ->assertRedirect(route('documents.library'));

        Storage::disk('private')->assertExists('documents/current.txt');
        Storage::disk('private')->assertExists('documents/previous.txt');
        $this->assertSoftDeleted('documents', ['id' => $document->id]);
    }

    public function test_a_stale_processing_job_does_not_change_the_current_version(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'original_filename' => 'current.txt',
            'storage_path' => 'documents/current.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
            'processing_status' => 'pending',
            'version_number' => 2,
            'extracted_text' => 'Current version text.',
        ]);

        app()->call([new ProcessDocument($document->id, 1), 'handle']);

        $this->assertSame('pending', $document->fresh()->processing_status);
        $this->assertSame('Current version text.', $document->fresh()->extracted_text);
        $this->assertSame(0, $document->chunks()->count());
    }

    public function test_version_download_uses_parent_document_permissions(): void
    {
        $this->seed();
        Storage::fake('private');
        $owner = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $other = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        Storage::disk('private')->put('documents/history.txt', 'Previous version contents');
        $document = Document::create([
            'uploaded_by' => $owner->id,
            'original_filename' => 'current.txt',
            'storage_path' => 'documents/current.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
            'processing_status' => 'completed',
        ]);
        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'uploaded_by' => $owner->id,
            'original_filename' => 'previous.txt',
            'storage_path' => 'documents/history.txt',
            'mime_type' => 'text/plain',
            'file_size' => 25,
        ]);

        $this->actingAs($other)
            ->get(route('documents.versions.download', [$document, $version]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('documents.versions.download', [$document, $version]))
            ->assertDownload('previous.txt');

        $this->assertTrue(AuditLog::where('action', 'document.version_downloaded')
            ->where('entity_id', $document->id)->exists());
    }

    public function test_restoring_a_version_makes_it_current_and_keeps_the_replaced_file_in_history(): void
    {
        $this->seed();
        Storage::fake('private');
        Queue::fake();
        $owner = User::where('email', 'employee@panelco3.local')->firstOrFail();
        Storage::disk('private')->put('documents/history.txt', 'Previous version contents');
        Storage::disk('private')->put('documents/current.txt', 'Current');
        $document = Document::create([
            'uploaded_by' => $owner->id,
            'original_filename' => 'current.txt',
            'storage_path' => 'documents/current.txt',
            'version_number' => 2,
            'mime_type' => 'text/plain',
            'file_size' => 7,
            'processing_status' => 'completed',
            'extracted_text' => 'Current extracted text',
            'summary' => 'Current summary',
        ]);
        DocumentChunk::create(['document_id' => $document->id, 'chunk_index' => 0, 'content' => 'Current']);
        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => 1,
            'uploaded_by' => $owner->id,
            'original_filename' => 'previous.txt',
            'storage_path' => 'documents/history.txt',
            'mime_type' => 'text/plain',
            'file_size' => 25,
        ]);

        $this->actingAs($owner)
            ->post(route('documents.versions.restore', [$document, $version]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(3, (int) $document->version_number);
        $this->assertSame('documents/history.txt', $document->storage_path);
        $this->assertSame('previous.txt', $document->original_filename);
        $this->assertSame($owner->id, (int) $document->current_version_uploaded_by);
        $this->assertTrue(DocumentVersion::where('document_id', $document->id)
            ->where('version_number', 2)->where('storage_path', 'documents/current.txt')->exists());
        $this->assertTrue(AuditLog::where('action', 'document.version_restored')
            ->where('entity_id', $document->id)->exists());
        // The restored file must be re-indexed so search and chat stop seeing the replaced text.
        $this->assertSame('pending', $document->processing_status);
        $this->assertNull($document->extracted_text);
        $this->assertNull($document->summary);
        $this->assertSame(0, $document->chunks()->count());
        Queue::assertPushed(ProcessDocument::class);
    }

    public function test_new_version_of_a_different_type_is_accepted_and_old_version_downloadable(): void
    {
        $this->seed();
        Storage::fake('private');
        Queue::fake();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        Storage::disk('private')->put('documents/v1.docx', 'Word version one');
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'original_filename' => 'report.docx',
            'storage_path' => 'documents/v1.docx',
            'file_hash' => hash('sha256', 'Word version one'),
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 16,
            'processing_status' => 'completed',
        ]);

        $this->actingAs($employee)->put(route('documents.update', $document), [
            'file' => UploadedFile::fake()->createWithContent('report.pdf', '%PDF-1.4 version two'),
        ])->assertRedirect(route('documents.preview', $document));

        $document->refresh();
        $this->assertSame(2, (int) $document->version_number);
        $this->assertSame('application/pdf', $document->mime_type);
        $v1 = DocumentVersion::where('document_id', $document->id)->where('version_number', 1)->firstOrFail();
        $this->get(route('documents.versions.download', [$document, $v1]))->assertOk();
    }

    public function test_migration_refuses_to_drop_unsaved_edited_content(): void
    {
        $this->seed();
        // RefreshDatabase already ran the migration, so bring one edited-content column back.
        if (! Schema::hasColumn('documents', 'content')) {
            Schema::table('documents', fn (Blueprint $table) => $table->longText('content')->nullable());
        }
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'original_filename' => 'edited.docx',
            'storage_path' => 'documents/edited.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 1,
        ]);
        DB::table('documents')->where('id', $document->id)->update(['content' => '<p>x</p>']);
        $migration = require database_path('migrations/2026_12_03_000001_drop_document_content_editor_columns.php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Documents still hold in-app edited content. Run smartdocs:bake-edited-content from a build before this migration.');

        $migration->up();
    }
}
