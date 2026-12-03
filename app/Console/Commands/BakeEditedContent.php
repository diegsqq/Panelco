<?php

namespace App\Console\Commands;

use App\Jobs\ProcessDocument;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentContentSanitizer;
use App\Services\DocumentDocxExporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BakeEditedContent extends Command
{
    protected $signature = 'smartdocs:bake-edited-content';
    protected $description = 'Store in-app edited content as a new DOCX version of each document and clear the editor columns';

    public function handle(DocumentDocxExporter $exporter, DocumentContentSanitizer $sanitizer): int
    {
        // Trashed documents can be restored, so their edits are baked too.
        $documents = Document::withTrashed()
            ->where(function ($query) {
                foreach (['content', 'content_header', 'content_footer'] as $column) {
                    $query->orWhere(fn ($q) => $q->whereNotNull($column)->where($column, '!=', ''));
                }
            })
            ->orderBy('id')
            ->get();

        $converted = 0;
        foreach ($documents as $document) {
            $html = $sanitizer->sanitize($document->content)
                . $sanitizer->sanitize($document->content_header)
                . $sanitizer->sanitize($document->content_footer);
            $text = preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text === '' && stripos($html, '<img') === false) {
                // Nothing worth keeping: an empty DOCX must not replace the real file.
                $document->update(['content' => null, 'content_header' => null, 'content_footer' => null]);
                $this->line("#{$document->id} {$document->original_filename}: no text, content cleared (not converted)");

                continue;
            }

            $binary = $exporter->export($document);
            $newPath = 'documents/' . now()->format('Y/m') . '/' . Str::uuid() . '.docx';
            if (! Storage::disk('private')->put($newPath, $binary)) {
                throw new \RuntimeException("The DOCX for document #{$document->id} could not be saved to private storage.");
            }

            $previousVersion = (int) $document->version_number;
            $editorId = $document->content_updated_by ?? $document->current_version_uploaded_by ?? $document->uploaded_by;

            try {
                DB::transaction(function () use ($document, $binary, $newPath, $editorId) {
                    DocumentVersion::create([
                        'document_id' => $document->id,
                        'version_number' => $document->version_number,
                        'uploaded_by' => $document->current_version_uploaded_by ?? $document->uploaded_by,
                        'original_filename' => $document->original_filename,
                        'storage_path' => $document->storage_path,
                        'file_hash' => $document->file_hash,
                        'mime_type' => $document->mime_type,
                        'file_size' => $document->file_size,
                    ]);

                    $document->chunks()->delete();
                    $document->update([
                        'original_filename' => pathinfo((string) $document->original_filename, PATHINFO_FILENAME) . '.docx',
                        'storage_path' => $newPath,
                        'file_hash' => hash('sha256', $binary),
                        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'file_size' => strlen($binary),
                        'version_number' => $document->version_number + 1,
                        'current_version_uploaded_by' => $editorId,
                        'content' => null,
                        'content_header' => null,
                        'content_footer' => null,
                        'extracted_text' => null,
                        'processing_status' => 'pending',
                        'processing_error' => null,
                    ]);

                    AuditLog::create([
                        'user_id' => $editorId,
                        'action' => 'document.content_baked',
                        'entity_type' => Document::class,
                        'entity_id' => $document->id,
                        'metadata' => [
                            'version_number' => $document->version_number,
                            'previous_version_number' => $document->version_number - 1,
                            'filename' => $document->original_filename,
                            'size' => $document->file_size,
                        ],
                    ]);
                });
            } catch (\Throwable $exception) {
                Storage::disk('private')->delete($newPath);
                throw $exception;
            }

            ProcessDocument::dispatch($document->id, $document->version_number);
            $converted++;
            $this->line("#{$document->id} {$document->original_filename}: version {$previousVersion} -> {$document->version_number}");
        }

        $cleared = $documents->count() - $converted;
        $this->info("Converted {$converted} document(s); cleared {$cleared} with no text.");

        return self::SUCCESS;
    }
}
