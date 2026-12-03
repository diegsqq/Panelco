<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\Document;
use App\Services\DocumentChunker;
use App\Services\DocumentExtractionService;
use App\Services\ExtractionFailedException;
use App\Services\UploadSuggester;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ProcessDocument implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $documentId, public ?int $versionNumber = null) {}

    public function handle(DocumentExtractionService $extractor, DocumentChunker $chunker, UploadSuggester $suggester): void
    {
        $document = DB::transaction(function () {
            $document = Document::query()->lockForUpdate()->find($this->documentId);
            if (! $document || $document->processing_status === 'completed'
                || ($this->versionNumber !== null && (int) $document->version_number !== $this->versionNumber)) {
                return null;
            }

            $document->update(['processing_status' => 'processing', 'processing_error' => null]);

            return $document;
        });
        if (! $document) {
            return;
        }

        $processingVersionNumber = (int) $document->version_number;

        try {
            $result = $extractor->extract($document);
        } catch (ExtractionFailedException $e) {
            $failedDocument = $this->failIfCurrentVersion($processingVersionNumber, $e->getMessage());
            if ($failedDocument) {
                $this->audit($failedDocument, 'document.processing_failed', ['error' => $e->getMessage()]);
            }

            return;
        } catch (\Throwable $e) {
            $failedDocument = $this->failIfCurrentVersion(
                $processingVersionNumber,
                'Unexpected processing error. Please retry or re-upload the document.'
            );
            if ($failedDocument) {
                $this->audit($failedDocument, 'document.processing_failed', []);
            }

            return;
        }

        $metadata = $suggester->suggestFromText($result['text']);

        $updates = [
            'extracted_text' => $result['text'],
            'title' => trim((string) $document->title) !== ''
                ? $document->title
                : ($metadata['title'] ?? $suggester->titleFromFilename($document->original_filename)),
            'document_type' => $document->document_type ?? $this->guessType($document),
            'suggested_category_id' => $metadata['category_id'],
            'suggested_category_reason' => $metadata['category_reason'],
            'reference_number' => $document->reference_number ?: $metadata['reference_number'],
            'sender' => $document->sender ?: $metadata['sender'],
            'recipient' => $document->recipient ?: $metadata['recipient'],
            'classification_review_status' => 'pending',
            'classification_reviewed_at' => null,
            'classification_reviewed_by' => null,
            'classification_review_note' => null,
            'processing_status' => 'completed',
            'processing_error' => null,
            'keywords' => $this->fallbackKeywords($result['text']),
        ];

        // Fall back to the processing date when no document date was detected.
        if ($document->document_date === null) {
            $updates['document_date'] = $metadata['document_date']
                ?? ($document->created_at ?? now())->toDateString();
        }

        $document = DB::transaction(function () use ($chunker, $document, $processingVersionNumber, $result, $updates) {
            $currentDocument = Document::query()->lockForUpdate()->find($document->id);
            if (! $currentDocument || (int) $currentDocument->version_number !== $processingVersionNumber) {
                return null;
            }

            $chunker->chunk($currentDocument, $result['text'], $result['pages']);
            $currentDocument->update($updates);

            return $currentDocument;
        });
        if (! $document) {
            return;
        }

        $this->audit($document, 'document.processed', ['chunks' => $document->chunks()->count()]);
    }

    private function failIfCurrentVersion(int $versionNumber, string $message): ?Document
    {
        return DB::transaction(function () use ($message, $versionNumber) {
            $document = Document::query()->lockForUpdate()->find($this->documentId);
            if (! $document || (int) $document->version_number !== $versionNumber) {
                return null;
            }

            $document->update(['processing_status' => 'failed', 'processing_error' => $message]);

            return $document;
        });
    }

    private function guessType(Document $document): ?string
    {
        return match (strtolower(pathinfo($document->original_filename, PATHINFO_EXTENSION))) {
            'pdf' => 'PDF',
            'docx' => 'Word Document',
            default => null,
        };
    }

    private function fallbackKeywords(string $text): ?string
    {
        $stop = ['the', 'and', 'for', 'with', 'that', 'this', 'from', 'have', 'will', 'your', 'about', 'into', 'their', 'there', 'which', 'would', 'could', 'should', 'other', 'than', 'then', 'them', 'these', 'those', 'such', 'only', 'also', 'more', 'most', 'some', 'each', 'every', 'very', 'just', 'over', 'under', 'between', 'through', 'during', 'before', 'after', 'above', 'below', 'again', 'further', 'once', 'here', 'when', 'where', 'why', 'how', 'all', 'any', 'both', 'each', 'few', 'more', 'most', 'other', 'some', 'such', 'no', 'nor', 'not', 'only', 'own', 'same', 'so', 'than', 'too', 'very', 'can', 'will', 'just', 'don', 'should', 'now'];

        preg_match_all('/\b[\p{L}]{4,}\b/u', mb_strtolower($text), $m);
        $counts = array_count_values($m[0] ?? []);
        foreach ($stop as $w) {
            unset($counts[$w]);
        }
        arsort($counts);

        $top = array_slice(array_keys($counts), 0, 6);

        return empty($top) ? null : implode(', ', $top);
    }

    private function audit(Document $document, string $action, array $metadata): void
    {
        AuditLog::create([
            'user_id' => null,
            'action' => $action,
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => $metadata,
        ]);
    }
}
