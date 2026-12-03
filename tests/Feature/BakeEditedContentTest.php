<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocument;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BakeEditedContentTest extends TestCase
{
    use RefreshDatabase;

    private function makeDocument(User $uploader, array $attributes = []): Document
    {
        return Document::create(array_merge([
            'uploaded_by' => $uploader->id,
            'title' => 'Board resolution',
            'original_filename' => 'resolution.txt',
            'storage_path' => 'documents/2026/11/resolution.txt',
            'file_hash' => 'hash-' . uniqid(),
            'version_number' => 1,
            'current_version_uploaded_by' => $uploader->id,
            'mime_type' => 'text/plain',
            'file_size' => 1024,
            'processing_status' => 'completed',
        ], $attributes));
    }

    public function test_bake_turns_edited_content_into_a_new_docx_version(): void
    {
        Storage::fake('private');
        Queue::fake();
        $user = User::factory()->create();
        $document = $this->makeDocument($user, ['content' => '<p>Edited body &amp; more</p>']);

        $this->artisan('smartdocs:bake-edited-content')->assertSuccessful();

        $document->refresh();
        $this->assertSame(2, (int) $document->version_number);
        $this->assertNull($document->content);
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $document->mime_type);
        $this->assertSame('resolution.docx', $document->original_filename);
        $this->assertSame('pending', $document->processing_status);

        $versions = DocumentVersion::where('document_id', $document->id)->get();
        $this->assertCount(1, $versions);
        $this->assertSame(1, (int) $versions[0]->version_number);
        $this->assertSame('documents/2026/11/resolution.txt', $versions[0]->storage_path);

        Storage::disk('private')->assertExists($document->storage_path);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('private')->path($document->storage_path)));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        // An unescaped "&" makes the DOCX unreadable in Word and in text extraction.
        $this->assertNotFalse(@simplexml_load_string($xml), 'word/document.xml is not well-formed XML.');
        $this->assertStringContainsString('Edited body &amp; more', $xml);
        // Default A4 page with 1" margins, in twips.
        $this->assertStringContainsString('w:w="11906" w:h="16838"', $xml);
        $this->assertStringContainsString('w:top="1440"', $xml);
        $this->assertTrue(AuditLog::where('action', 'document.content_baked')->where('entity_id', $document->id)->exists());
        Queue::assertPushed(ProcessDocument::class, fn ($job) => $job->documentId === $document->id && $job->versionNumber === 2);
    }

    public function test_bake_clears_content_with_no_text_without_creating_a_version(): void
    {
        Storage::fake('private');
        Queue::fake();
        $user = User::factory()->create();
        $whitespace = $this->makeDocument($user, ['content' => "  \n\t ", 'content_footer' => '<p>&nbsp;</p>']);
        $emptyMarkup = $this->makeDocument($user, ['content' => '<p> </p>', 'content_header' => '<p><br></p>']);

        $this->artisan('smartdocs:bake-edited-content')->assertSuccessful();

        foreach ([$whitespace, $emptyMarkup] as $document) {
            $fresh = $document->fresh();
            $this->assertNull($fresh->content);
            $this->assertNull($fresh->content_header);
            $this->assertNull($fresh->content_footer);
            $this->assertSame(1, (int) $fresh->version_number);
            $this->assertSame($document->storage_path, $fresh->storage_path);
            $this->assertSame($document->file_hash, $fresh->file_hash);
            $this->assertSame('text/plain', $fresh->mime_type);
        }
        $this->assertSame(0, DocumentVersion::count());
        $this->assertSame(0, AuditLog::where('action', 'document.content_baked')->count());
        Queue::assertNothingPushed();
    }

    public function test_bake_converts_image_only_content(): void
    {
        Storage::fake('private');
        Queue::fake();
        $user = User::factory()->create();
        $pixel = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $document = $this->makeDocument($user, ['content' => '<p><img src="' . $pixel . '" alt=""></p>']);

        $this->artisan('smartdocs:bake-edited-content')->assertSuccessful();

        $this->assertSame(2, (int) $document->fresh()->version_number);
        $this->assertSame(1, DocumentVersion::count());
    }

    public function test_bake_is_a_no_op_when_no_document_has_edited_content(): void
    {
        Storage::fake('private');
        Queue::fake();
        $user = User::factory()->create();
        $this->makeDocument($user, ['content' => '', 'content_header' => null]);

        $this->artisan('smartdocs:bake-edited-content')->assertSuccessful();

        $this->assertSame(0, DocumentVersion::count());
        Queue::assertNothingPushed();
    }

    public function test_bake_includes_documents_in_the_trash(): void
    {
        Storage::fake('private');
        Queue::fake();
        $user = User::factory()->create();
        $trashed = $this->makeDocument($user, ['content' => '<p>Trashed edit</p>']);
        $trashed->delete();

        $this->artisan('smartdocs:bake-edited-content')->assertSuccessful();

        $trashed = Document::withTrashed()->findOrFail($trashed->id);
        $this->assertNull($trashed->content);
        $this->assertSame(2, (int) $trashed->version_number);
        $this->assertSoftDeleted('documents', ['id' => $trashed->id]);
    }
}
