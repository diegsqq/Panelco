<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function document(User $user, array $attributes = []): Document
    {
        return Document::create(array_merge([
            'uploaded_by' => $user->id,
            'title' => 'Preview test',
            'original_filename' => 'report.pdf',
            'storage_path' => 'documents/report.pdf',
            'file_hash' => hash('sha256', 'preview contents'),
            'current_version_uploaded_by' => $user->id,
            'mime_type' => 'application/pdf',
            'file_size' => 16,
            'processing_status' => 'completed',
            'access_level' => 'all_employees',
        ], $attributes));
    }

    public function test_pdf_preview_renders_the_original_file_from_private_storage(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $document = $this->document($user);
        Storage::disk('private')->put($document->storage_path, '%PDF-1.4 preview contents');

        $this->actingAs($user)->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('PDF preview of', false)
            ->assertSee(route('documents.view', $document), false)
            ->assertSee('Upload new version', false)
            ->assertSee(route('documents.edit', $document), false);

        $response = $this->actingAs($user)->get(route('documents.view', $document));
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('%PDF-1.4 preview contents', $response->streamedContent());
    }

    public function test_docx_preview_renders_original_file_as_sandboxed_html(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $document = $this->document($user, [
            'original_filename' => 'inventory.docx',
            'storage_path' => 'documents/inventory.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->addSection()->addText('Network inventory');
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);
        Storage::disk('private')->put($document->storage_path, file_get_contents($tmp));
        @unlink($tmp);

        $this->actingAs($user)->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee(route('documents.preview-html', $document), false);

        $response = $this->actingAs($user)->get(route('documents.preview-html', $document));
        $response->assertOk()->assertSee('Network inventory');
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_unreadable_docx_preview_shows_a_download_message(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $document = $this->document($user, [
            'original_filename' => 'broken.docx',
            'storage_path' => 'documents/broken.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
        Storage::disk('private')->put($document->storage_path, 'not a zip archive');

        $response = $this->actingAs($user)->get(route('documents.preview-html', $document));
        $response->assertOk()->assertSee('Preview unavailable — download the file', false);
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_preview_hides_edit_button_for_users_without_update_permission(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $document = $this->document($owner);
        Storage::disk('private')->put($document->storage_path, '%PDF-1.4 preview contents');

        $this->actingAs($viewer)->get(route('documents.preview', $document))
            ->assertOk()
            ->assertDontSee('Upload new version', false);
    }

    public function test_text_preview_shows_extracted_or_original_text(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $document = $this->document($user, [
            'original_filename' => 'notes.txt',
            'storage_path' => 'documents/notes.txt',
            'mime_type' => 'text/plain',
            'extracted_text' => 'Extracted paragraph from the uploaded file.',
        ]);
        Storage::disk('private')->put($document->storage_path, 'Original text from the uploaded file.');

        $this->actingAs($user)->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('Original text from the uploaded file.', false)
            ->assertDontSee('Preview unavailable', false);
    }

    public function test_missing_stored_file_shows_a_clear_preview_error(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $document = $this->document($user);

        $this->actingAs($user)->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('Preview unavailable', false)
            ->assertSee('not available in centralized storage', false);
    }
}
