<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessDocument;
use App\Mail\DocumentApprovalNotification;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAccessLog;
use App\Models\DocumentCategory;
use App\Models\DocumentComment;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\DocumentContentSanitizer;
use App\Services\DocumentDocxExporter;
use App\Services\DocumentPdfRenderer;
use App\Services\DuplicateDocumentDetector;
use App\Support\DocumentTemplates;
use App\Support\PageLayout;
use App\Services\UploadSuggester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public const MAX_KB = 1048576;

    private function uploadRules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:' . implode(',', config('smartdocs.upload.allowed_extensions')), 'max:' . config('smartdocs.upload.max_kb', self::MAX_KB)],
            'title' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:document_categories,id'],
            'document_date' => ['nullable', 'date'],
            'file_last_modified' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function __construct()
    {
        $this->middleware('auth');
    }

    private function visibleToUser(Request $request)
    {
        return Document::with(['category', 'department', 'uploader'])
            ->visibleTo($request->user())
            ->latest();
    }

    public function index(Request $request): View
    {
        return $this->renderLibrary($request);
    }

    public function folder(Request $request, DocumentCategory $category): View
    {
        abort_unless($category->isReachableBy($request->user()), 403);

        $request->merge(['category_id' => $category->id]);

        return $this->renderLibrary($request);
    }

    private function renderLibrary(Request $request): View
    {
        $validated = $this->validatedLibraryFilters($request);
        $query = $this->filteredLibraryQuery($request, $validated);
        $search = trim((string) ($validated['q'] ?? ''));
        $visibleIds = (clone $this->visibleToUser($request))->reorder()->select('documents.id');
        $categoryIds = Document::query()->whereIn('id', $visibleIds)
            ->where(function ($q) {
                $q->whereNotNull('category_id')->orWhereNotNull('suggested_category_id');
            })
            ->selectRaw('COALESCE(category_id, suggested_category_id) as category_id')
            ->distinct()->pluck('category_id');
        $departmentIds = Document::query()->whereIn('id', $visibleIds)
            ->where(function ($q) {
                $q->whereNotNull('department_id')->orWhereNotNull('suggested_department_id');
            })
            ->selectRaw('COALESCE(department_id, suggested_department_id) as department_id')
            ->distinct()->pluck('department_id');
        $uploaderIds = Document::query()->whereIn('id', $visibleIds)
            ->whereNotNull('uploaded_by')->distinct()->pluck('uploaded_by');
        $categories = DocumentCategory::whereIn('id', $categoryIds)->orderBy('name')->get();
        $folders = DocumentCategory::visibleTo($request->user())->orderBy('name')->get();
        $departments = Department::whereIn('id', $departmentIds)->orderBy('name')->get();

        // Accurate document count per department across ALL visible documents
        // (not just the current paginated page).
        $deptDocCounts = Document::query()
            ->whereIn('id', $visibleIds)
            ->selectRaw('COALESCE(department_id, suggested_department_id) as dept_id, COUNT(*) as cnt')
            ->groupBy('dept_id')
            ->pluck('cnt', 'dept_id');

        // Accurate document count per category across ALL visible documents.
        $catDocCounts = Document::query()
            ->whereIn('id', $visibleIds)
            ->selectRaw('COALESCE(category_id, suggested_category_id) as cat_id, COUNT(*) as cnt')
            ->groupBy('cat_id')
            ->pluck('cnt', 'cat_id');

        $uploaders = \App\Models\User::whereIn('id', $uploaderIds)->orderBy('name')->get();
        $users = \App\Models\User::orderBy('name')->get();

        $sort = $validated['sort'] ?? 'newest';
        $documents = $query->paginate(15)->appends($request->except(['page']));

        return view('documents.index', compact(
            'documents', 'search', 'categories', 'folders', 'departments', 'uploaders', 'users', 'validated', 'sort',
            'deptDocCounts', 'catDocCounts'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $this->validatedLibraryFilters($request);
        $query = $this->filteredLibraryQuery($request, $validated);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Could not open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Title',
                'Original filename',
                'Department',
                'Category',
                'Processing status',
                'Document date',
                'Uploaded by',
                'File size (bytes)',
            ]);

            $query->chunk(500, function ($documents) use ($output): void {
                foreach ($documents as $document) {
                    fputcsv($output, array_map($this->spreadsheetSafeValue(...), [
                        $document->title ?: $document->original_filename,
                        $document->original_filename,
                        $document->department?->name ?? $document->suggestedDepartment?->name,
                        $document->category?->name ?? $document->suggestedCategory?->name,
                        $document->processing_status,
                        $document->document_date?->format('Y-m-d'),
                        $document->uploader?->name,
                        $document->file_size,
                    ]));
                }
            });

            fclose($output);
        }, 'smartdocs-documents-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedLibraryFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['pending', 'processing', 'completed', 'failed'])],
            'category_id' => ['nullable', 'integer', 'exists:document_categories,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'uploader_id' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'alphabetical'])],
            'favorite' => ['nullable', 'boolean'],
            'recent' => ['nullable', 'boolean'],
            'shared' => ['nullable', 'boolean'],
            'tag' => ['nullable', 'string', 'max:50'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function filteredLibraryQuery(Request $request, array $validated): Builder
    {
        $query = $this->visibleToUser($request)->with(['suggestedCategory', 'suggestedDepartment']);
        $search = trim((string) ($validated['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('original_filename', 'like', $like)
                    ->orWhere('keywords', 'like', $like)
                    ->orWhere('extracted_text', 'like', $like)
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                    ->orWhereHas('suggestedCategory', fn ($c) => $c->where('name', 'like', $like));
            });
        }

        if (! empty($validated['category_id'])) {
            $query->whereRaw('COALESCE(documents.category_id, documents.suggested_category_id) = ?', [
                (int) $validated['category_id'],
            ]);
        }

        if (! empty($validated['department_id'])) {
            $query->whereRaw('COALESCE(documents.department_id, documents.suggested_department_id) = ?', [
                (int) $validated['department_id'],
            ]);
        }

        if (! empty($validated['uploader_id'])) {
            $query->where('uploaded_by', $validated['uploader_id']);
        }

        if (! empty($validated['date_from'])) {
            $query->whereDate('document_date', '>=', $validated['date_from']);
        }

        if (! empty($validated['date_to'])) {
            $query->whereDate('document_date', '<=', $validated['date_to']);
        }

        if (! empty($validated['status'])) {
            $query->where('processing_status', $validated['status']);
        }

        if (! empty($validated['favorite'])) {
            $query->whereHas('favoritedBy', fn ($q) => $q->where('users.id', $request->user()->id));
        }

        if (! empty($validated['recent'])) {
            $query->whereNotNull('last_opened_at')
                ->orderByDesc('last_opened_at');
        }

        if (! empty($validated['shared'])) {
            $query->where('uploaded_by', '!=', $request->user()->id)
                ->where(function ($q) use ($request) {
                    $q->where('access_level', 'all_employees')
                        ->orWhereHas('authorizedUsers', fn ($u) => $u->where('users.id', $request->user()->id));
                });
        }

        if (! empty($validated['tag'])) {
            $query->whereJsonContains('tags', $validated['tag']);
        }

        $sort = $validated['sort'] ?? 'newest';
        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'alphabetical' => $query->orderByRaw("COALESCE(NULLIF(title, ''), original_filename) asc")->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query;
    }

    private function spreadsheetSafeValue(mixed $value): string
    {
        $value = (string) ($value ?? '');
        if (preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    public function create(): View
    {
        $categories = DocumentCategory::visibleTo(auth()->user())->orderBy('name')->get();
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('documents.create', compact('categories', 'users'));
    }

    public function edit(Document $document): View
    {
        $this->authorize('update', $document);

        $document->load(['category', 'department']);
        $categories = DocumentCategory::visibleTo(auth()->user())->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('documents.edit', compact('document', 'categories', 'departments'));
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $data = $request->validate([
            'file' => ['sometimes', 'required', 'file', 'mimes:' . implode(',', config('smartdocs.upload.allowed_extensions')), 'max:' . config('smartdocs.upload.max_kb', self::MAX_KB)],
            'title' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:document_categories,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'document_date' => ['nullable', 'date'],
            'expiration_date' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'sender' => ['nullable', 'string', 'max:255'],
            'recipient' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($data['category_id'])) {
            $category = DocumentCategory::findOrFail($data['category_id']);
            abort_unless($category->isVisibleTo($request->user()), 403);
        }

        // Department drives who can see the document — only managers/admins
        // may move it to another department.
        $payload = [
            'title' => trim((string) ($data['title'] ?? '')) !== '' ? $data['title'] : null,
            'category_id' => $data['category_id'] ?? null,
            'document_date' => $data['document_date'] ?? null,
            'expiration_date' => $data['expiration_date'] ?? null,
            'reference_number' => $data['reference_number'] ?? null,
            'sender' => $data['sender'] ?? null,
            'recipient' => $data['recipient'] ?? null,
        ];
        if ($request->user()->isManager()) {
            $payload['department_id'] = $data['department_id'] ?? null;
        }

        $file = $request->file('file');
        if ($file !== null) {
            $duplicateDetector = app(DuplicateDocumentDetector::class);
            $fileHash = $duplicateDetector->hash($file);
            $isCurrentFile = $document->file_hash !== null && hash_equals($document->file_hash, $fileHash);

            if (! $isCurrentFile && $duplicateDetector->exists($fileHash, $file->getSize(), $request->user())) {
                $currentDocument = $document->fresh();
                $isCurrentFile = $currentDocument?->file_hash !== null
                    && hash_equals($currentDocument->file_hash, $fileHash);

                if (! $isCurrentFile) {
                    return back()->withErrors(['file' => 'This exact file is already stored in the library.'])->withInput();
                }
            }
            if ($isCurrentFile) {
                $file = null;
            }
        }

        if ($file !== null) {
            $newPath = $file->store('documents/' . now()->format('Y/m'), 'private');
            if (! is_string($newPath)) {
                abort(500, 'The replacement file could not be saved to private storage.');
            }

            try {
                DB::transaction(function () use ($document, $payload, $file, $fileHash, $newPath, $request) {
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
                    $document->update(array_merge($payload, [
                        'original_filename' => $file->getClientOriginalName(),
                        'storage_path' => $newPath,
                        'file_hash' => $fileHash,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'version_number' => $document->version_number + 1,
                        'current_version_uploaded_by' => $request->user()->id,
                        'document_type' => null,
                        'summary' => null,
                        'keywords' => null,
                        'extracted_text' => null,
                        'processing_status' => 'pending',
                        'processing_error' => null,
                        'classification_confidence' => null,
                        'suggested_category_id' => null,
                        'suggested_category_reason' => null,
                        'suggested_department_id' => null,
                        'suggested_department_reason' => null,
                        'department_classification_confidence' => null,
                        'classification_review_status' => 'pending',
                        'classification_reviewed_at' => null,
                        'classification_reviewed_by' => null,
                        'classification_review_note' => null,
                        'approved_at' => null,
                        'approved_by' => null,
                        'approval_status' => 'pending',
                        'approval_reviewed_at' => null,
                        'approval_reviewed_by' => null,
                        'approval_review_note' => null,
                    ]));
                });
            } catch (\Throwable $exception) {
                Storage::disk('private')->delete($newPath);
                throw $exception;
            }
        } else {
            $document->update($payload);
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.updated',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['fields' => array_keys($data)],
        ]);

        if ($file !== null) {
            ProcessDocument::dispatch($document->id, $document->version_number);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'document.version_uploaded',
                'entity_type' => Document::class,
                'entity_id' => $document->id,
                'metadata' => [
                    'version_number' => $document->version_number,
                    'previous_version_number' => $document->version_number - 1,
                    'filename' => $document->original_filename,
                    'size' => $document->file_size,
                ],
            ]);
        }

        return redirect()->route('documents.edit-content', $document)->with('status', 'Document updated.');
    }

    /**
     * In-app rich text editor: lets an authorized user edit the document's
     * content (body, page header and page footer) directly in SmartDocs.
     */
    public function editContent(Request $request, Document $document, OnlyOfficeController $onlyOffice): View
    {
        $readOnly = $request->boolean('view');

        if (config('onlyoffice.enabled')) {
            return $onlyOffice->edit($document, $readOnly);
        }

        return $this->editWord($document, $readOnly);
    }

    /**
     * In-app Word-style editor, kept available when OnlyOffice is disabled.
     */
    public function editWord(Document $document, bool $readOnly = false): View
    {
        $this->authorize($readOnly ? 'view' : 'update', $document);

        $document->load('contentEditor');

        return view('documents.edit-content', [
            'document' => $document,
            'templates' => DocumentTemplates::all(),
            'readOnly' => $readOnly,
        ]);
    }

    /**
     * Autosave endpoint for the content editor. Sanitizes every fragment
     * through the allowlist before persisting, and answers with the exact
     * timestamp so the UI can show when the last save landed.
     */
    public function updateContent(Request $request, Document $document, DocumentContentSanitizer $sanitizer): JsonResponse
    {
        $this->authorize('update', $document);

        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:400000'],
            'header' => ['nullable', 'string', 'max:20000'],
            'footer' => ['nullable', 'string', 'max:20000'],
            'page_paper' => ['nullable', 'string', Rule::in(array_keys(PageLayout::PAPERS))],
            'page_orientation' => ['nullable', 'string', Rule::in(array_keys(PageLayout::ORIENTATIONS))],
            'page_margins' => ['nullable', 'string', Rule::in(array_keys(PageLayout::MARGINS))],
        ]);

        $previousUpdate = $document->content_updated_at;

        $document->update([
            'content' => $sanitizer->sanitize($data['content'] ?? ''),
            'content_header' => $sanitizer->sanitize($data['header'] ?? ''),
            'content_footer' => $sanitizer->sanitize($data['footer'] ?? ''),
            'page_paper' => $data['page_paper'] ?? $document->page_paper,
            'page_orientation' => $data['page_orientation'] ?? $document->page_orientation,
            'page_margins' => $data['page_margins'] ?? $document->page_margins,
            'content_updated_at' => now(),
            'content_updated_by' => $request->user()->id,
        ]);

        // Autosave fires every few seconds while someone types, so only the
        // first save of a burst is written to the audit trail to keep it
        // readable (and bounded) instead of logging every keystroke batch.
        if ($previousUpdate === null || $previousUpdate->diffInSeconds(now()) >= 60) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'document.content_updated',
                'entity_type' => Document::class,
                'entity_id' => $document->id,
                'metadata' => [
                    'content_length' => mb_strlen((string) $document->content),
                ],
            ]);
        }

        return response()->json([
            'ok' => true,
            'saved_at' => $document->content_updated_at->format('d M Y, H:i:s'),
            'content_length' => mb_strlen((string) $document->content),
        ]);
    }

    /**
     * Export the edited document content to a real, editable .docx file.
     */
    public function exportContentDocx(
        Document $document,
        DocumentDocxExporter $exporter,
        DocumentContentSanitizer $sanitizer
    ): \Symfony\Component\HttpFoundation\Response {
        $this->authorize('download', $document);

        if (trim((string) $document->content) === '' && trim((string) $document->content_header) === '' && trim((string) $document->content_footer) === '') {
            abort(409, 'There is no edited content to export yet.');
        }

        $binary = $exporter->export($document);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.exported',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['format' => 'docx', 'filename' => $document->title . '.docx'],
        ]);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $document->title) . '.docx';
        if ($filename === '.docx') {
            $filename = 'document.docx';
        }

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Export the edited document content to a printable PDF.
     */
    public function printPage(Document $document): \Illuminate\Contracts\View\View
    {
        $this->authorize('download', $document);
        $document->load(['category', 'department', 'uploader', 'versions.uploader']);
        return view('documents.print', compact('document'));
    }

    /**
     * Export the edited document content to a printable PDF.
     */
    public function exportContentPdf(
        Document $document,
        DocumentPdfRenderer $renderer
    ): \Symfony\Component\HttpFoundation\Response {
        $this->authorize('download', $document);

        if (trim((string) $document->content) === '' && trim((string) $document->content_header) === '' && trim((string) $document->content_footer) === '') {
            abort(409, 'There is no edited content to export yet.');
        }

        $binary = $renderer->render($document);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.exported',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['format' => 'pdf', 'filename' => $document->title . '.pdf'],
        ]);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $document->title) . '.pdf';
        if ($filename === '.pdf') {
            $filename = 'document.pdf';
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Export a user-selected subset of the edited content to PDF.
     */
    public function exportContentSelectionPdf(
        Request $request,
        Document $document,
        DocumentPdfRenderer $renderer
    ): \Symfony\Component\HttpFoundation\Response {
        $this->authorize('download', $document);

        $data = $request->validate([
            'html' => ['required', 'string', 'max:400000'],
            'header' => ['nullable', 'string', 'max:20000'],
            'footer' => ['nullable', 'string', 'max:20000'],
            'page_paper' => ['nullable', 'string', Rule::in(array_keys(PageLayout::PAPERS))],
            'page_orientation' => ['nullable', 'string', Rule::in(array_keys(PageLayout::ORIENTATIONS))],
            'page_margins' => ['nullable', 'string', Rule::in(array_keys(PageLayout::MARGINS))],
        ]);

        $binary = $renderer->render(
            $document,
            $data['html'],
            $data['header'] ?? null,
            $data['footer'] ?? null,
            $data['page_paper'] ?? null,
            $data['page_orientation'] ?? null,
            $data['page_margins'] ?? null
        );

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.exported',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['format' => 'pdf-selection'],
        ]);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $document->title) . '-selection.pdf';
        if ($filename === '-selection.pdf') {
            $filename = 'document-selection.pdf';
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * AJAX: stores an image chosen in the content editor inside private
     * storage and returns the URL used to embed it in the document.
     */
    public function storeContentImage(Request $request, Document $document): JsonResponse
    {
        $this->authorize('update', $document);

        $request->validate([
            'image' => ['required', 'file', 'mimes:png,jpeg,jpg,gif,webp', 'max:5120'],
        ]);

        $file = $request->file('image');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

        $path = $file->storeAs('content-images/' . $document->id, $filename, 'private');
        if (! is_string($path)) {
            return response()->json(['message' => 'The image could not be saved.'], 500);
        }

        return response()->json([
            'url' => route('documents.content-image', ['document' => $document, 'filename' => $filename]),
            'filename' => $file->getClientOriginalName(),
        ], 201);
    }

    /**
     * Serves an embedded content image. Access follows the document's own
     * view permission, so the private disk never becomes publicly reachable.
     */
    public function contentImage(Document $document, string $filename): StreamedResponse
    {
        $this->authorize('view', $document);

        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.(?:png|jpe?g|gif|webp)$/', $filename) === 1, 404);

        $path = 'content-images/' . $document->id . '/' . $filename;
        abort_unless(Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, $filename, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * AJAX: reads the selected file and proposes editable title, category,
     * and document date before the user actually uploads.
     */
    public function suggest(Request $request, UploadSuggester $suggester): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:' . implode(',', config('smartdocs.upload.allowed_extensions')), 'max:' . config('smartdocs.upload.max_kb', self::MAX_KB)],
            'file_last_modified' => ['nullable', 'integer', 'min:1'],
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');

        if (! in_array($file->getMimeType(), config('smartdocs.upload.allowed_mimes', self::ALLOWED_MIMES), true)) {
            return response()->json(['message' => 'Unsupported file type.'], 422);
        }

        $clientTs = $request->filled('file_last_modified') ? (int) $request->input('file_last_modified') : null;

        return response()->json($suggester->suggest($file, $clientTs));
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedMimes = config('smartdocs.upload.allowed_mimes', self::ALLOWED_MIMES);
        $maxKb = (int) config('smartdocs.upload.max_kb', self::MAX_KB);

        $accessData = $request->validate([
            'access_level' => ['sometimes', Rule::in(['private', 'link', 'all_employees'])],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);
        $accessLevel = $accessData['access_level'] ?? 'private';
        $sharedUserIds = array_values(array_unique(array_map('intval', $accessData['user_ids'] ?? [])));

        $uploaded = $request->file('file') ?? $request->file('files');
        if ($uploaded === null) {
            return back()->withErrors(['file' => 'Please choose at least one file.'])->withInput();
        }
        $files = is_array($uploaded) ? $uploaded : [$uploaded];

        $title = app(UploadSuggester::class)->normalizeTitle(trim((string) $request->input('title', '')));
        $categoryId = $request->input('category_id') ?: null;
        if ($categoryId !== null) {
            $category = DocumentCategory::findOrFail($categoryId);
            abort_unless($category->isVisibleTo($request->user()), 403);
        }
        $documentDate = $request->input('document_date') ?: null;
        $fileLastModified = $request->input('file_last_modified');

        $single = count($files) === 1;

        $count = 0;
        $duplicates = [];
        $unsupported = [];
        $duplicateDetector = app(DuplicateDocumentDetector::class);
        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();

            // Word/Office temporary lock files are never real documents; skip
            // them silently so they do not abort or clutter the upload.
            if (str_starts_with($originalName, '~$')) {
                continue;
            }

            if (! in_array($file->getMimeType(), $allowedMimes, true)) {
                $unsupported[] = $originalName;

                continue;
            }

            if ($file->getSize() > $maxKb * 1024) {
                return back()->withErrors(['file' => $originalName . ' exceeds the ' . number_format($maxKb / 1024, 0) . ' MB limit.'])->withInput();
            }

            $fileHash = $duplicateDetector->hash($file);
            if ($duplicateDetector->exists($fileHash, $file->getSize(), $request->user())) {
                $duplicates[] = $originalName;

                continue;
            }

            $path = $file->store('documents/' . now()->format('Y/m'), 'private');

            $docTitle = $single && $title !== '' ? $title : null;

            $document = Document::create([
                'uploaded_by' => $request->user()->id,
                'title' => $docTitle,
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'file_hash' => $fileHash,
                'current_version_uploaded_by' => $request->user()->id,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'department_id' => $request->user()->department_id,
                'category_id' => $categoryId,
                'document_date' => $documentDate
                    ?? ($single ? app(UploadSuggester::class)->creationDate($file, $fileLastModified) : null),
                'processing_status' => 'pending',
                'access_level' => $accessLevel,
            ]);

            if ($sharedUserIds !== []) {
                $document->authorizedUsers()->sync($sharedUserIds);
            }

            ProcessDocument::dispatch($document->id, $document->version_number);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'document.uploaded',
                'entity_type' => Document::class,
                'entity_id' => $document->id,
                'metadata' => [
                    'filename' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'access_level' => $accessLevel,
                    'shared_with' => $sharedUserIds,
                ],
            ]);

            $count++;
        }

        $response = redirect()->route('documents.library');
        if ($count > 0) {
            $response->with('status', $count === 1
                ? 'Document uploaded and queued for processing.'
                : $count . ' documents uploaded and queued for processing.');
        }
        $skipped = array_filter([
            $unsupported !== [] ? 'Skipped unsupported file(s): ' . implode(', ', $unsupported) . '.' : null,
            $duplicates !== [] ? 'Skipped identical file(s): ' . implode(', ', $duplicates) . '.' : null,
        ]);
        if ($skipped !== []) {
            $response->with('warning', ($count === 0 ? 'No new documents were uploaded. ' : '') . implode(' ', $skipped));
        }

        return $response;
    }

    public function downloadVersion(Document $document, DocumentVersion $version): StreamedResponse
    {
        $this->authorize('download', $document);
        abort_unless((int) $version->document_id === (int) $document->id, 404);

        if (! Storage::disk('private')->exists($version->storage_path)) {
            abort(404, 'Version file not found in private storage.');
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.version_downloaded',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => [
                'version_number' => $version->version_number,
                'filename' => $version->original_filename,
            ],
        ]);

        return Storage::disk('private')->download($version->storage_path, $version->original_filename);
    }

    public function download(Document $document): StreamedResponse
    {
        $this->authorize('download', $document);

        if (! Storage::disk('private')->exists($document->storage_path)) {
            abort(404, 'File not found in private storage.');
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.downloaded',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['filename' => $document->original_filename],
        ]);

        return Storage::disk('private')->download($document->storage_path, $document->original_filename);
    }

    /**
     * In-system preview. Uses the original file from centralized private
     * storage for PDFs/images, OnlyOffice for Word files, and extracted text
     * as a readable fallback.
     */
    public function preview(Document $document): View
    {
        $this->authorize('view', $document);

        $mime = strtolower((string) $document->mime_type);
        $filename = strtolower((string) $document->original_filename);
        $disk = Storage::disk('private');
        $fileExists = $disk->exists($document->storage_path);

        $previewType = 'error';
        $previewSource = null;
        $previewText = null;
        $previewError = null;

        if (! $fileExists) {
            $previewError = 'The original file is not available in centralized storage. It may have been moved or removed.';
        } elseif (str_contains($mime, 'pdf') || str_ends_with($filename, '.pdf')) {
            $previewType = 'pdf';
            $previewSource = route('documents.view', $document);
        } elseif (str_starts_with($mime, 'image/') || preg_match('/\.(png|jpe?g|gif|webp|bmp)$/', $filename) === 1) {
            $previewType = 'image';
            $previewSource = route('documents.view', $document);
        } elseif (str_contains($mime, 'word') || str_contains($mime, 'wordprocessingml') || str_ends_with($filename, '.docx')) {
            if (config('onlyoffice.enabled') && $this->onlyOfficeReachable()) {
                $previewType = 'onlyoffice';
                $previewSource = route('documents.edit-content', $document) . '?view=1';
            } elseif (trim((string) $document->content) !== '') {
                // The document has been edited in-app — render the HTML in a sandboxed frame.
                $previewType = 'html';
                $previewSource = route('documents.preview-html', $document);
            } else {
                // Fall back to extracted plain text (decode HTML entities, clean OCR noise).
                $raw = html_entity_decode(trim((string) $document->extracted_text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $previewText = $raw !== '' ? $raw : null;
                $previewType = $previewText !== null ? 'text' : 'error';
                if ($previewText === null) {
                    $previewError = 'No preview is available for this document. Download it to view the original.';
                }
            }
        } elseif (str_contains($mime, 'text/') || str_ends_with($filename, '.txt')) {
            $raw = $disk->get($document->storage_path);
            $previewText = trim($raw !== null ? $raw : (string) $document->extracted_text);
            $previewType = $previewText !== '' ? 'text' : 'error';
            if ($previewText === '') {
                $previewError = 'This text file is empty or could not be read.';
            }
        } else {
            $previewError = 'This file type cannot be previewed in P-ARCHIVE. Download the file to view it.';
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.previewed',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => [
                'filename' => $document->original_filename,
                'preview_type' => $previewType,
            ],
        ]);

        return view('documents.preview', compact(
            'document',
            'previewType',
            'previewSource',
            'previewText',
            'previewError'
        ));
    }

    /**
     * Serve the in-app HTML content as a self-contained page inside a sandboxed
     * iframe so the preview looks like a rendered document rather than raw text.
     */
    /**
     * Whether the ONLYOFFICE Document Server answers. Cached briefly so a
     * stopped server doesn't add a timeout to every preview.
     */
    private function onlyOfficeReachable(): bool
    {
        return \Illuminate\Support\Facades\Cache::remember('onlyoffice.reachable', 30, function (): bool {
            try {
                return \Illuminate\Support\Facades\Http::timeout(2)
                    ->get(config('onlyoffice.url') . '/healthcheck')
                    ->successful();
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public function previewHtml(Document $document): \Illuminate\Http\Response
    {
        $this->authorize('view', $document);

        $content = (string) $document->content;

        // Minimal but clean document shell with the same font/spacing as the editor.
        $html = '<!DOCTYPE html><html lang="en"><head>'
            . '<meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>'
            . 'body{margin:2rem auto;max-width:860px;font-family:Calibri,Carlito,"Segoe UI",Arial,sans-serif;'
            . 'font-size:11pt;line-height:1.5;color:#1a1a1a;background:#fff}'
            . 'table{border-collapse:collapse;width:100%;margin-bottom:1rem}'
            . 'td,th{border:1px solid #ccc;padding:4px 8px;vertical-align:top}'
            . 'p{margin:0 0 .5em}h1,h2,h3,h4{margin:.8em 0 .3em}'
            . 'img{max-width:100%}'
            . '</style></head><body>'
            . $content
            . '</body></html>';

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function view(Document $document): StreamedResponse
    {
        $this->authorize('download', $document);

        if (! Storage::disk('private')->exists($document->storage_path)) {
            abort(404, 'File not found in private storage.');
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.viewed',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['filename' => $document->original_filename],
        ]);

        // Inline disposition: PDFs and images render in the browser tab.
        return Storage::disk('private')->response(
            $document->storage_path,
            $document->original_filename,
            [],
            'inline'
        );
    }

    public function toPdf(Document $document): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorize('download', $document);

        if (! \Illuminate\Support\Facades\Storage::disk('private')->exists($document->storage_path)) {
            abort(404, 'File not found in private storage.');
        }

        $mime = $document->mime_type ?? '';
        $content = \Illuminate\Support\Facades\Storage::disk('private')->get($document->storage_path);

        if ($mime === 'application/pdf') {
            return \Illuminate\Support\Facades\Storage::disk('private')->download($document->storage_path, $document->original_filename);
        }

        $html = '<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;} pre{white-space:pre-wrap;word-wrap:break-word;} img{max-width:100%;}</style></head><body>';

        if (str_starts_with($mime, 'image/')) {
            $html .= '<img src="data:' . $mime . ';base64,' . base64_encode($content) . '" alt="Document">';
        } elseif ($mime === 'text/plain') {
            $html .= '<pre>' . e($content) . '</pre>';
        } elseif ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $tmp = tempnam(sys_get_temp_dir(), 'docx');
            file_put_contents($tmp, $content);
            try {
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($tmp);
                $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
                ob_start();
                $writer->save('php://output');
                $docHtml = ob_get_clean();
                // Strip outer html/head/body wrappers if present, keep inner content.
                $html .= $docHtml;
            } finally {
                @unlink($tmp);
            }
        } else {
            abort(415, 'Unsupported file type for PDF conversion.');
        }

        $html .= '</body></html>';

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = pathinfo($document->original_filename, PATHINFO_FILENAME) . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function thumb(Document $document): StreamedResponse
    {
        // Lightweight image preview for lists/detail pages: same access
        // rules as view(), but no audit log (thumbnails fire on every page
        // load) and short browser cache.
        $this->authorize('download', $document);

        if (! Storage::disk('private')->exists($document->storage_path)) {
            abort(404, 'File not found in private storage.');
        }

        return Storage::disk('private')->response(
            $document->storage_path,
            $document->original_filename,
            ['Cache-Control' => 'private, max-age=3600'],
            'inline'
        );
    }

    public function retry(Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        if ($document->processing_status !== 'failed') {
            return back()->withErrors(['document' => 'Only failed documents can be retried.']);
        }

        // No duplicate records or chunks: reuse the same row.
        $document->update(['processing_status' => 'pending', 'processing_error' => null]);
        ProcessDocument::dispatch($document->id, $document->version_number);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.retry',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => [],
        ]);

        return back()->with('status', 'Document re-queued for processing.');
    }

    public function approve(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $data = $request->validate([
            'category_id' => ['nullable', 'required_without:department_id', 'exists:document_categories,id'],
            'department_id' => ['nullable', 'required_without:category_id', 'exists:departments,id'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $request->user()->isAdmin() && ! empty($data['department_id'])
            && ! $request->user()->canAccessDepartment((int) $data['department_id'])) {
            return back()->withErrors([
                'department_id' => 'You cannot assign this document to a department you cannot access.',
            ])->withInput();
        }

        $reviewedAt = now();
        $updates = [
            'classification_review_status' => 'approved',
            'classification_reviewed_at' => $reviewedAt,
            'classification_reviewed_by' => $request->user()->id,
            'classification_review_note' => $data['review_note'] ?? null,
        ];
        if (array_key_exists('category_id', $data)) {
            $updates['category_id'] = $data['category_id'];
        }
        if (array_key_exists('department_id', $data)) {
            $updates['department_id'] = $data['department_id'];
        }
        $document->update($updates);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.classification_approved',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => [
                'suggested_category_id' => $document->suggested_category_id,
                'suggested_department_id' => $document->suggested_department_id,
                'suggested_category_reason' => $document->suggested_category_reason,
                'suggested_department_reason' => $document->suggested_department_reason,
                'category_confidence' => $document->classification_confidence,
                'department_confidence' => $document->department_classification_confidence,
                'category_id' => $document->category_id,
                'department_id' => $document->department_id,
                'review_note' => $data['review_note'] ?? null,
            ],
        ]);

        return back()->with('status', 'Classification review saved.');
    }

    public function rejectClassification(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        if ($document->suggested_category_id === null && $document->suggested_department_id === null) {
            return back()->withErrors(['classification' => 'There are no suggestions to reject.']);
        }

        $data = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $reviewedAt = now();
        $document->update([
            'classification_review_status' => 'rejected',
            'classification_reviewed_at' => $reviewedAt,
            'classification_reviewed_by' => $request->user()->id,
            'classification_review_note' => $data['review_note'] ?? null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.classification_rejected',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => [
                'suggested_category_id' => $document->suggested_category_id,
                'suggested_department_id' => $document->suggested_department_id,
                'category_confidence' => $document->classification_confidence,
                'department_confidence' => $document->department_classification_confidence,
                'suggested_category_reason' => $document->suggested_category_reason,
                'suggested_department_reason' => $document->suggested_department_reason,
                'review_note' => $data['review_note'] ?? null,
            ],
        ]);

        return back()->with('status', 'Classification suggestions rejected.');
    }

    public function clone(Document $document): RedirectResponse
    {
        $this->authorize('view', $document);

        $disk = Storage::disk('private');
        if (! $disk->exists($document->storage_path)) {
            return redirect()->route('documents.edit-content', $document)
                ->withErrors(['file' => 'Source file is missing; cannot copy.']);
        }

        $newPath = 'documents/' . now()->format('Y/m') . '/copy-' . uniqid() . '-' . $document->original_filename;
        $disk->copy($document->storage_path, $newPath);

        $clone = $document->replicate();
        $clone->uploaded_by = auth()->id();
        $clone->current_version_uploaded_by = auth()->id();
        $clone->storage_path = $newPath;
        $clone->title = ($document->title ?: $document->original_filename) . ' (copy)';
        $clone->version_number = 1;
        $clone->created_at = now();
        $clone->updated_at = now();
        $clone->save();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.cloned',
            'entity_type' => Document::class,
            'entity_id' => $clone->id,
            'metadata' => ['source_id' => $document->id],
        ]);

        return redirect()->route('documents.edit-content', $clone)
            ->with('status', 'Document copied. You are editing the copy.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $docId = $document->id;
        $document->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'document.deleted',
            'entity_type' => Document::class,
            'entity_id' => $docId,
            'metadata' => [],
        ]);

        return redirect()->route('documents.library')->with('status', 'Document moved to the recycle bin.');
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'document_ids' => 'required|array',
            'document_ids.*' => 'required|integer|exists:documents,id',
        ]);

        $documentIds = $validated['document_ids'];
        $deletedCount = 0;

        foreach ($documentIds as $docId) {
            $document = Document::find($docId);
            if ($document && $request->user()->can('delete', $document)) {
                $document->delete();

                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'document.deleted',
                    'entity_type' => Document::class,
                    'entity_id' => $docId,
                    'metadata' => ['bulk_delete' => true],
                ]);

                $deletedCount++;
            }
        }

        $message = $deletedCount === 1 
            ? 'Document moved to the recycle bin.' 
            : "$deletedCount documents moved to the recycle bin.";

        return redirect()->route('documents.library')->with('status', $message);
    }

    public function trash(Request $request): View
    {
        abort_unless($request->user()->isManager(), 403);

        $query = Document::onlyTrashed()
            ->with(['department', 'uploader'])
            ->latest('deleted_at');
        $user = $request->user();
        if (! $user->isAdmin()) {
            $allowedDeptIds = $user->departments()->pluck('departments.id')
                ->push($user->department_id)->filter()->unique()->values();
            $query->where(function ($q) use ($user, $allowedDeptIds) {
                $q->where('uploaded_by', $user->id)
                    ->orWhereIn('department_id', $allowedDeptIds)
                    ->orWhereNull('department_id')
                    ->orWhereIn('id', $user->authorizedDocuments()->withTrashed()->pluck('documents.id'));
            });
        }

        $documents = $query->paginate(20);

        return view('documents.trash', compact('documents'));
    }

    public function restore(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('restore', $document);
        abort_unless($document->trashed(), 404);

        $storagePaths = $document->versions()->pluck('storage_path')
            ->prepend($document->storage_path);
        foreach ($storagePaths as $storagePath) {
            if (! Storage::disk('private')->exists($storagePath)) {
                return back()->withErrors([
                    'document' => 'This document cannot be restored because one or more stored files are missing.',
                ]);
            }
        }

        $document->restore();
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.restored',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => [],
        ]);

        return redirect()->route('documents.trash')->with('status', 'Document restored.');
    }

    /**
     * Restore several documents from the recycle bin (audit P3-21). Each one is
     * authorized and checked like a single restore; failures are reported, not hidden.
     */
    public function restoreMany(Request $request): RedirectResponse
    {
        $ids = $request->validate(['documents' => ['required', 'array', 'max:100'], 'documents.*' => ['integer']])['documents'];
        $restored = 0;
        $skipped = 0;

        foreach (Document::onlyTrashed()->whereIn('id', $ids)->get() as $document) {
            $paths = $document->versions()->pluck('storage_path')->prepend($document->storage_path);
            if ($request->user()->cannot('restore', $document)
                || $paths->contains(fn ($p) => ! Storage::disk('private')->exists($p))) {
                $skipped++;
                continue;
            }
            $document->restore();
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'document.restored',
                'entity_type' => Document::class,
                'entity_id' => $document->id,
                'metadata' => ['bulk' => true],
            ]);
            $restored++;
        }

        $message = $restored.' '.\Illuminate\Support\Str::plural('document', $restored).' restored.';
        if ($skipped) {
            $message .= ' '.$skipped.' could not be restored (no access or missing files).';
        }

        return redirect()->route('documents.trash')->with($skipped ? 'warning' : 'status', $message);
    }

    public function queue(Request $request): View
    {
        $base = $this->visibleToUser($request);
        $stats = [
            'pending' => (clone $base)->where('processing_status', 'pending')->count(),
            'processing' => (clone $base)->where('processing_status', 'processing')->count(),
            'completed' => (clone $base)->where('processing_status', 'completed')->count(),
            'failed' => (clone $base)->where('processing_status', 'failed')->count(),
        ];
        // Filter tabs (audit P3-19); default shows everything that is not finished.
        $status = in_array($request->query('status'), ['pending', 'processing', 'failed', 'completed'], true)
            ? $request->query('status') : null;
        $items = (clone $base)
            ->when($status, fn ($q) => $q->where('processing_status', $status),
                fn ($q) => $q->whereIn('processing_status', ['pending', 'processing', 'failed']))
            ->paginate(15)->withQueryString();

        return view('queue.index', compact('stats', 'items', 'status'));
    }

    public function approvals(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $documents = $this->visibleToUser($request)
            ->where('processing_status', 'completed')
            ->where('approval_status', 'pending')
            ->with(['uploader', 'department'])
            ->orderBy('created_at')
            ->paginate(15);

        return view('documents.approvals', compact('documents'));
    }

    public function classificationReviews(Request $request): View
    {
        abort_unless($request->user()->isManager(), 403);

        $documents = $this->visibleToUser($request)
            ->where('processing_status', 'completed')
            ->where('classification_review_status', 'pending')
            ->where(function ($query) {
                $query->whereNotNull('suggested_category_id')
                    ->orWhereNotNull('suggested_department_id');
            })
            ->with(['uploader', 'department', 'suggestedCategory', 'suggestedDepartment'])
            ->orderBy('created_at')
            ->paginate(15);

        return view('documents.classification-reviews', compact('documents'));
    }

    public function approveDocument(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        if ($document->processing_status !== 'completed') {
            return back()->withErrors(['approval' => 'Only processed documents can be approved.']);
        }

        $data = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $reviewedAt = now();
        $document->update([
            'approval_status' => 'approved',
            'approved_at' => $reviewedAt,
            'approved_by' => $request->user()->id,
            'approval_reviewed_at' => $reviewedAt,
            'approval_reviewed_by' => $request->user()->id,
            'approval_review_note' => $data['review_note'] ?? null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.approved',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['review_note' => $data['review_note'] ?? null],
        ]);
        $this->notifyUploaderOfApproval($document, $request, true, $data['review_note'] ?? null);

        return back()->with('status', 'Document approved.');
    }

    public function rejectDocument(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        if ($document->processing_status !== 'completed') {
            return back()->withErrors(['approval' => 'Only processed documents can be rejected.']);
        }

        $data = $request->validate([
            'review_note' => ['required', 'string', 'max:1000'],
        ]);
        $reviewedAt = now();
        $document->update([
            'approval_status' => 'rejected',
            'approved_at' => null,
            'approved_by' => null,
            'approval_reviewed_at' => $reviewedAt,
            'approval_reviewed_by' => $request->user()->id,
            'approval_review_note' => $data['review_note'],
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.rejected',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['review_note' => $data['review_note']],
        ]);
        $this->notifyUploaderOfApproval($document, $request, false, $data['review_note']);

        return back()->with('status', 'Document rejected.');
    }

    public function submitDocument(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $document->update([
            'workflow_status' => 'submitted',
            'submitted_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.submitted',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'submitted');

        return back()->with('status', 'Document submitted for review.');
    }

    public function startDocumentReview(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $document->update([
            'workflow_status' => 'under_review',
            'reviewed_at' => null,
            'reviewed_by' => null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.review_started',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'under_review');

        return back()->with('status', 'Document marked as under review.');
    }

    public function approveWorkflow(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $data = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $document->update([
            'workflow_status' => 'approved',
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'review_decision_note' => $data['review_note'] ?? null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.workflow_approved',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['review_note' => $data['review_note'] ?? null],
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'approved');

        return back()->with('status', 'Document approved.');
    }

    public function rejectWorkflow(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $data = $request->validate([
            'review_note' => ['required', 'string', 'max:1000'],
        ]);

        $document->update([
            'workflow_status' => 'rejected',
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
            'review_decision_note' => $data['review_note'],
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.workflow_rejected',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['review_note' => $data['review_note']],
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'rejected');

        return back()->with('status', 'Document rejected.');
    }

    public function archiveDocument(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $document->update(['workflow_status' => 'archived']);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.archived',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'archived');

        return back()->with('status', 'Document archived.');
    }

    public function assignDocument(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('approve', $document);

        $data = $request->validate([
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $document->update(['assigned_to' => $data['assigned_to'] ?? null]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.assigned',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['assigned_to' => $data['assigned_to'] ?? null],
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'assigned');

        return back()->with('status', 'Assignment updated.');
    }

    public function addDocumentComment(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('view', $document);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'section_ref' => ['nullable', 'string', 'max:200'],
        ]);

        DocumentComment::create([
            'document_id' => $document->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'section_ref' => $data['section_ref'] ?? null,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.commented',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
        ]);

        $this->notifyWorkflowParticipants($document, $request->user(), 'commented');

        return back()->with('status', 'Comment added.');
    }

    public function shareDocument(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $data = $request->validate([
            'access_level' => ['sometimes', 'required', Rule::in(['private', 'link', 'all_employees'])],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        if (isset($data['access_level'])) {
            $document->access_level = $data['access_level'];
        }
        $document->authorizedUsers()->sync($data['user_ids'] ?? []);
        $document->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.shared',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['user_ids' => $data['user_ids'] ?? []],
        ]);

        return back()->with('status', 'Sharing updated.');
    }

    public function restoreVersion(Request $request, Document $document, DocumentVersion $version): RedirectResponse
    {
        $this->authorize('update', $document);
        abort_unless((int) $version->document_id === (int) $document->id, 404);

        if (! Storage::disk('private')->exists($version->storage_path)) {
            return back()->withErrors(['version' => 'The selected version file is no longer available.']);
        }

        DB::transaction(function () use ($document, $version, $request) {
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

            $document->update([
                'version_number' => $document->version_number + 1,
                'current_version_uploaded_by' => $request->user()->id,
                'original_filename' => $version->original_filename,
                'storage_path' => $version->storage_path,
                'file_hash' => $version->file_hash,
                'mime_type' => $version->mime_type,
                'file_size' => $version->file_size,
            ]);
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'document.version_restored',
            'entity_type' => Document::class,
            'entity_id' => $document->id,
            'metadata' => ['restored_version' => $version->version_number],
        ]);

        return back()->with('status', 'Previous version restored.');
    }

    public function toggleFavorite(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('view', $document);

        $user = $request->user();
        if ($document->favoritedBy()->where('users.id', $user->id)->exists()) {
            $document->favoritedBy()->detach($user->id);
        } else {
            $document->favoritedBy()->attach($user->id);
        }

        return back()->with('status', 'Favorites updated.');
    }

    public function updateDocumentTags(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $data = $request->validate([
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $document->update(['tags' => $tags]);

        return back()->with('status', 'Tags updated.');
    }

    public function storageUsage(Request $request): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isManager(), 403);

        $usage = \App\Models\Department::query()
            ->leftJoin('documents', 'documents.department_id', '=', 'departments.id')
            ->selectRaw('departments.id, departments.name, COUNT(documents.id) as document_count, COALESCE(SUM(documents.file_size),0) as total_bytes')
            ->groupBy('departments.id', 'departments.name')
            ->orderBy('departments.name')
            ->get();

        $total = (int) Document::sum('file_size');

        return view('documents.storage-usage', compact('usage', 'total'));
    }

    private function notifyWorkflowParticipants(Document $document, $actor, string $event): void
    {
        $recipients = collect([$document->uploader, $document->assignedTo])
            ->filter()
            ->unique('id')
            ->reject(fn ($user) => $user->id === $actor->id);

        foreach ($recipients as $recipient) {
            if (! ($recipient->notify_doc_approval ?? true)) {
                continue;
            }
            try {
                Mail::raw(
                    "Document \"{$document->title}\" status changed to {$event} by {$actor->name}.",
                    function ($message) use ($recipient, $document, $event) {
                        $message->to($recipient->email)
                            ->subject("P-ARCHIVE: {$document->title} — {$event}");
                    }
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private function notifyUploaderOfApproval(Document $document, Request $request, bool $approved, ?string $reviewNote): void
    {
        $uploader = $document->uploader;
        if (! $uploader || ! $uploader->notify_doc_approval) {
            return;
        }

        try {
            Mail::to($uploader->email)->send(new DocumentApprovalNotification(
                $document,
                $request->user()->name,
                $approved,
                $reviewNote
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
