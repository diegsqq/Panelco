<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\MessageSource;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\Ai\AiProvider;
use App\Services\DocumentEditService;
use App\Services\DocumentRetrievalService;
use App\Support\MarkdownLite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'throttle:30,1']);
    }

    public function index(Request $request): View
    {
        $document = null;
        if ($request->filled('document_id')) {
            $data = $request->validate([
                'document_id' => ['required', 'integer', 'exists:documents,id'],
            ]);
            $document = Document::findOrFail($data['document_id']);
            $this->authorize('view', $document);
        }

        $conversations = Conversation::where('user_id', auth()->id())->latest()->paginate(12);
        $accessibleCompleted = app(DocumentRetrievalService::class)
            ->accessibleDocuments($request->user())
            ->where('processing_status', 'completed');

        $availableDocuments = (clone $accessibleCompleted)
            ->with('category:id,name')
            ->orderByRaw("COALESCE(NULLIF(title, ''), original_filename)")
            ->get(['id', 'title', 'original_filename', 'category_id', 'mime_type', 'file_size', 'updated_at']);

        $recentDocuments = (clone $accessibleCompleted)
            ->with('category:id,name')
            ->latest('updated_at')
            ->limit(4)
            ->get(['id', 'title', 'original_filename', 'category_id', 'mime_type', 'updated_at']);

        $indexedChunkCount = \App\Models\DocumentChunk::query()
            ->whereIn('document_id', (clone $accessibleCompleted)->select('documents.id'))
            ->count();

        return view('chat.index', compact(
            'conversations',
            'document',
            'availableDocuments',
            'recentDocuments',
            'indexedChunkCount'
        ));
    }

    public function show(Conversation $conversation): View
    {
        abort_unless((int) $conversation->user_id === (int) auth()->id(), 403, 'Access denied.');
        $conversation->load(['document', 'comparisonDocument', 'messages.sources.document']);
        if ($conversation->document !== null) {
            $this->authorize('view', $conversation->document);
        }
        if ($conversation->comparisonDocument !== null) {
            $this->authorize('view', $conversation->comparisonDocument);
        }

        return view('chat.show', compact('conversation'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'document_id' => ['nullable', 'required_with:comparison_document_id', 'integer', 'exists:documents,id'],
            'comparison_document_id' => ['nullable', 'integer', 'different:document_id', 'exists:documents,id'],
        ]);
        $document = isset($data['document_id']) ? Document::findOrFail($data['document_id']) : null;
        $comparisonDocument = isset($data['comparison_document_id'])
            ? Document::findOrFail($data['comparison_document_id'])
            : null;
        if ($document !== null) {
            $this->authorize('view', $document);
        }
        if ($comparisonDocument !== null) {
            $this->authorize('view', $comparisonDocument);
        }

        $conversation = Conversation::create([
            'user_id' => auth()->id(),
            'title' => mb_substr(trim($data['question']), 0, 40),
            'document_id' => $document?->id,
            'comparison_document_id' => $comparisonDocument?->id,
        ]);

        $this->ask($conversation, trim($data['question']), $document, $comparisonDocument);

        return redirect()->route('chat.show', $conversation);
    }

    public function askMessage(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless((int) $conversation->user_id === (int) auth()->id(), 403, 'Access denied.');
        $data = $request->validate(['question' => ['required', 'string', 'max:2000']]);

        $document = $conversation->document;
        $comparisonDocument = $conversation->comparisonDocument;
        if ($conversation->comparison_document_id !== null && ($document === null || $comparisonDocument === null)) {
            return back()->withErrors([
                'question' => 'A selected comparison document is no longer available. Start a new comparison with available documents.',
            ]);
        }
        if ($document !== null) {
            $this->authorize('view', $document);
        }
        if ($comparisonDocument !== null) {
            $this->authorize('view', $comparisonDocument);
        }
        $this->ask($conversation, trim($data['question']), $document, $comparisonDocument);

        return redirect()->route('chat.show', $conversation);
    }

    public function destroy(Conversation $conversation): RedirectResponse
    {
        abort_unless((int) $conversation->user_id === (int) auth()->id(), 403, 'Access denied.');
        $conversation->delete();

        return redirect()->route('chat.index')->with('status', 'Conversation deleted.');
    }

    private function ask(
        Conversation $conversation,
        string $question,
        ?Document $document = null,
        ?Document $comparisonDocument = null
    ): void
    {
        $conversation->messages()->create(['role' => 'user', 'content' => $question]);

        // Build conversation history to give the AI memory of the thread.
        // Fetch the last 10 messages (excluding the one just saved) so the AI
        // can answer follow-up questions coherently.
        $history = $conversation->messages()
            ->whereIn('role', ['user', 'assistant'])
            ->orderBy('id')
            ->limit(10)
            ->get(['role', 'content'])
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        // Follow-up memory: short follow-ups ("what about the second one?",
        // "and the dates?") inherit terms from the previous question so
        // retrieval stays in context. The answer still cites fresh evidence.
        $searchQuestion = $this->withFollowUpContext($conversation, $question);

        $answer = $comparisonDocument !== null
            ? $this->generateComparisonAnswer(auth()->user(), $searchQuestion, $document, $comparisonDocument, $question)
            : $this->generateAnswer(auth()->user(), $searchQuestion, $document, $question, allowEdit: $document !== null, history: $history);

        // If the AI produced an edit plan (a "change X to Y" instruction on a
        // document-scoped chat), apply the replacement to the document content
        // right now so the user doesn't have to open the editor separately.
        if (! empty($answer['edit']) && $document !== null) {
            $this->applyEditPlan($document, $answer['edit'], auth()->user());
        }

        $assistant = $conversation->messages()->create(['role' => 'assistant', 'content' => $answer['content']]);

        // Citations are built server-side from the actual retrieval hits,
        // so every source ID is guaranteed to belong to the evidence set.
        foreach ($answer['chunks'] as $hit) {
            MessageSource::create([
                'chat_message_id' => $assistant->id,
                'document_id' => $hit['document']->id,
                'document_chunk_id' => $hit['chunk']->id,
                'page_number' => $hit['chunk']->page_number,
                'supporting_excerpt' => $hit['excerpt'],
                'relevance_score' => min(1, $hit['score'] / 10),
            ]);
        }
    }

    /**
     * Compare evidence retrieved independently from each authorized document.
     *
     * @return array{content: string, chunks: list<array{chunk: \App\Models\DocumentChunk, document: Document, score: int, excerpt: string}>}
     */
    private function generateComparisonAnswer(
        User $user,
        string $searchQuestion,
        Document $firstDocument,
        Document $secondDocument,
        string $question
    ): array {
        if ($reply = $this->smallTalk($question)) {
            return ['content' => $reply, 'chunks' => []];
        }

        $retrieval = app(DocumentRetrievalService::class);
        $first = $retrieval->retrieve($user, $searchQuestion, documentId: $firstDocument->id);
        $second = $retrieval->retrieve($user, $searchQuestion, documentId: $secondDocument->id);

        foreach ([$first, $second] as $result) {
            if ($result['status'] !== DocumentRetrievalService::STATUS_OK) {
                return [
                    'content' => $result['status'] === DocumentRetrievalService::STATUS_DB_ERROR
                        ? DocumentRetrievalService::statusMessage($result['status'])
                        : 'Both selected documents must be processed and have searchable text before they can be compared.',
                    'chunks' => [],
                ];
            }
        }

        $chunks = array_merge($first['chunks'], $second['chunks']);
        $passages = array_map(fn ($hit) => [
            'title' => $hit['document']->title ?? $hit['document']->original_filename,
            'page' => $hit['chunk']->page_number,
            'excerpt' => $hit['excerpt'],
        ], $chunks);
        $compareQuestion = "Compare these two selected documents. Identify supported similarities and differences, " .
            "attribute every finding to its document, and state when the provided passages are insufficient. " .
            "Question: {$question}";
        $generated = app(AiProvider::class)->available()
            ? app(AiProvider::class)->answer($compareQuestion, $passages)
            : null;

        if ($generated !== null) {
            return ['content' => $generated, 'chunks' => $chunks];
        }

        $lines = [];
        foreach ($chunks as $hit) {
            $title = $hit['document']->title ?? $hit['document']->original_filename;
            $page = $hit['chunk']->page_number !== null ? " (p. {$hit['chunk']->page_number})" : '';
            $lines[] = "**{$title}**{$page}: \"{$hit['excerpt']}\"";
        }

        return [
            'content' => "I couldn't generate a comparison, so here are the source passages from each selected document for you to compare:\n\n" .
                implode("\n\n", $lines) .
                "\n\n_The AI service is temporarily unavailable; no conclusions have been inferred._",
            'chunks' => $chunks,
        ];
    }

    /**
     * Answer a question from the document index. Shared by the chat pages
     * and the inline "Ask Lightning" button on the document page.
     *
     * @return array{content: string, chunks: list<array{chunk: \App\Models\DocumentChunk, document: Document, score: int, excerpt: string}>, edit: ?array}
     */
    private function generateAnswer(
        User $user,
        string $searchQuestion,
        ?Document $document,
        string $question,
        bool $allowEdit = false,
        array $history = []
    ): array {
        // Greetings and identity questions are answered directly.
        if ($reply = $this->smallTalk($question)) {
            return ['content' => $reply, 'chunks' => [], 'edit' => null];
        }

        $retrieval = app(DocumentRetrievalService::class);

        // Only the signed in-editor endpoint may return an edit. A plain
        // "change X to Y" there is an instruction, not a factual question.
        if ($allowEdit && $document !== null) {
            $plan = app(DocumentEditService::class)
                ->plan($question, $retrieval->fullDocumentText($document));

            if ($plan !== null) {
                if (! $user->can('update', $document)) {
                    return [
                        'content' => 'You do not have permission to edit this document.',
                        'chunks' => [],
                        'edit' => null,
                    ];
                }

                return [
                    'content' => 'Done. I changed "' . $plan['searchString'] . '" to "'
                        . $plan['replaceString'] . '" in ' . $plan['occurrences'] . ' place(s).',
                    'chunks' => [],
                    'edit' => $plan,
                ];
            }
        }
        // In-editor and document-scoped chat must see the whole document, not
        // just the first five indexed chunks or keyword-matched excerpts.
        $result = $document !== null
            ? $retrieval->fullDocument($user, $document)
            : $retrieval->retrieve($user, $searchQuestion);

        if ($result['status'] !== DocumentRetrievalService::STATUS_OK) {
            // No document match — if AI is available, still answer the question
            // from general knowledge (useful for greetings, general queries, etc.)
            // unless the user specifically scoped to a document.
            if ($document === null && $result['status'] === DocumentRetrievalService::STATUS_NO_MATCH) {
                $ai = app(AiProvider::class);
                if ($ai->available()) {
                    $generated = $ai->answer($question, [], $history);
                    if ($generated !== null && ! $this->isBareRefusal($generated)) {
                        return ['content' => $generated, 'chunks' => [], 'edit' => null];
                    }
                }
            }

            $message = $result['status'] === DocumentRetrievalService::STATUS_NO_MATCH
                && $this->hasPendingTitleMatch($user, $question, $document?->id)
                ? 'This document is still being processed and is not available for searching yet. Please try again after processing is complete.'
                : DocumentRetrievalService::statusMessage($result['status']);

            return ['content' => $message, 'chunks' => [], 'edit' => null];
        }

        $ai = app(AiProvider::class);
        $passages = array_map(function ($h) {
            $baseTitle = $h['document']->title ?? $h['document']->original_filename;
            $cat = $h['document']->category?->name;
            return [
                'title' => $cat ? "{$baseTitle} [{$cat}]" : $baseTitle,
                'page' => $h['chunk']->page_number,
                'excerpt' => $h['excerpt'],
            ];
        }, $result['chunks']);

        $generated = $ai->available() ? $ai->answer($question, $passages, $history) : null;

        if ($generated !== null && ! $this->isBareRefusal($generated)) {
            $content = $generated;
        } elseif ($generated !== null) {
            // Legacy models were told to refuse with one fixed sentence. Show
            // the closest document text instead of a dead-end answer.
            $content = $this->closestPassagesReply($retrieval, $result['chunks'], $question);
        } else {
            $lines = [];
            foreach ($result['chunks'] as $i => $hit) {
                $doc = $hit['document'];
                $title = $doc->title ?? $doc->original_filename;
                $page = $hit['chunk']->page_number !== null ? " (p. {$hit['chunk']->page_number})" : '';
                $lines[] = ($i + 1) . ". **{$title}**{$page}: \"{$hit['excerpt']}\"";
            }
            $content = "Based on " . count($lines) . " passage(s) from your authorized documents:\n\n"
                . implode("\n\n", $lines)
                . "\n\n_Showing direct excerpts — the AI service is temporarily unavailable, so no generated summary is provided._";
        }

        return ['content' => $content, 'chunks' => $result['chunks'], 'edit' => null];
    }

    /**
     * Apply a DocumentEditService plan to the document's stored content.
     * Public so OnlyOfficeController can call it after a chat-based edit.
     */
    public function applyEditPlanPublic(Document $document, array $plan, User $user): void
    {
        $this->applyEditPlan($document, $plan, $user);
    }

    /**
     * Apply a DocumentEditService plan to the document's stored content.
     * Works on:
     *  - The original .docx file (XML-level patch, preserves formatting)
     *  - The HTML content field (in-app editor, if already edited)
     *  - The plain-text extracted_text field
     *  - Indexed chunks
     */
    private function applyEditPlan(Document $document, array $plan, User $user): void
    {
        $search  = $plan['searchString']  ?? '';
        $replace = $plan['replaceString'] ?? '';

        if ($search === '' || $search === $replace) {
            return;
        }

        $changed = false;
        $hadInAppContent = trim((string) $document->content) !== '';

        // ── 1. Patch the original .docx when it has never been in-app edited ──
        // This keeps the original formatting (tables, images, fonts) intact
        // so OnlyOffice reloads a properly formatted file, not a plain-text export.
        if (! $hadInAppContent
            && trim((string) $document->storage_path) !== ''
            && \Illuminate\Support\Facades\Storage::disk('private')->exists((string) $document->storage_path)
            && strtolower(pathinfo((string) $document->storage_path, PATHINFO_EXTENSION)) === 'docx'
        ) {
            try {
                $this->patchDocxFile($document, $search, $replace);
                $changed = true;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('AI edit: docx patch failed', [
                    'document_id' => $document->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // ── 2. Apply to the HTML content (in-app editor) ──────────────────
        if ($hadInAppContent) {
            $newContent = str_replace($search, $replace, (string) $document->content);
            if ($newContent !== (string) $document->content) {
                $document->content = $newContent;
                $changed = true;
            }
        }

        // ── 3. Apply to extracted_text ─────────────────────────────────────
        if (trim((string) $document->extracted_text) !== '') {
            $newText = str_replace($search, $replace, (string) $document->extracted_text);
            if ($newText !== (string) $document->extracted_text) {
                $document->extracted_text = $newText;
                $changed = true;
            }
        }

        if (! $changed) {
            return;
        }

        $document->content_updated_at = now();
        $document->content_updated_by = $user->id;
        $document->save();

        // ── 4. Update indexed chunks so searches reflect the edit ──────────
        $document->chunks()
            ->where('content', 'like', '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%')
            ->each(function ($chunk) use ($search, $replace) {
                $chunk->update(['content' => str_replace($search, $replace, (string) $chunk->content)]);
            });

        AuditLog::create([
            'user_id'     => $user->id,
            'action'      => 'document.content_updated',
            'entity_type' => Document::class,
            'entity_id'   => $document->id,
            'metadata'    => [
                'source'      => 'lightning_ai_chat',
                'search'      => $search,
                'replace'     => $replace,
                'occurrences' => $plan['occurrences'] ?? 1,
            ],
        ]);
    }

    /**
     * Patch a .docx file on the private disk by doing a find-and-replace
     * directly inside its word/document.xml (and header/footer XMLs).
     * Works by unzipping in memory, replacing, and rezipping.
     */
    /**
     * Patch a .docx file on the private disk using an XML-aware run-merging
     * approach that handles text split across multiple Word runs.
     * Delegates to DocxPatcher service.
     */
    private function patchDocxFile(Document $document, string $search, string $replace): void
    {
        $patched = app(\App\Services\DocxPatcher::class)
            ->patch((string) $document->storage_path, $search, $replace);

        if (! $patched) {
            throw new \RuntimeException("Search string not found in docx: {$search}");
        }
    }
    private function isBareRefusal(string $reply): bool
    {
        $normalized = mb_strtolower(trim(strip_tags($reply)));

        return str_contains($normalized, "couldn't verify that information from the available documents")
            || str_contains($normalized, 'could not verify that information from the available documents')
            || (str_contains($normalized, 'the document does not contain') && str_contains($normalized, 'cannot be verified'))
            || (str_contains($normalized, 'cannot be verified or applied') && str_contains($normalized, 'document'));
    }

    /**
     * @param  list<array{chunk: \App\Models\DocumentChunk, document: Document, score: int, excerpt: string}>  $chunks
     */
    private function closestPassagesReply(
        DocumentRetrievalService $retrieval,
        array $chunks,
        string $question
    ): string {
        $lines = [];

        foreach ($chunks as $hit) {
            $doc = $hit['document'];
            $title = $doc->title ?? $doc->original_filename;
            $page = $hit['chunk']->page_number !== null ? " (p. {$hit['chunk']->page_number})" : '';

            foreach ($retrieval->snippets($hit['excerpt'], $question, 2) as $snippet) {
                $lines[] = "**{$title}**{$page}: \"{$snippet}\"";
            }

            if (count($lines) >= 3) {
                break;
            }
        }

        if ($lines === []) {
            $lines[] = 'No matching text was found in the available document.';
        }

        return "The document does not state a direct answer. Here is the closest relevant text:\n\n"
            . implode("\n\n", array_slice($lines, 0, 3))
            . "\n\n_No unsupported answer was added._";
    }

    /**
     * Inline ask on the document page: same permission-first retrieval and
     * answer generation as chat, returned as HTML for on-page rendering.
     */
    public function askDocument(Request $request, Document $document): JsonResponse
    {
        $this->authorize('view', $document);

        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
        ]);
        $question = trim($data['question']);

        $answer = $this->generateAnswer($request->user(), $question, $document, $question);

        return response()->json([
            'question' => $question,
            'answer' => MarkdownLite::render($answer['content'])->toHtml(),
            'sources' => array_values(array_map(fn ($hit) => [
                'title' => $hit['document']->title ?? $hit['document']->original_filename,
                'page' => $hit['chunk']->page_number,
                'excerpt' => $hit['excerpt'],
            ], $answer['chunks'])),
        ]);
    }

    /**
     * Shared answer generation for trusted server-side callers such as the
     * signed OnlyOffice chat endpoint.
     *
     * @return array{content: string, chunks: list<array<string, mixed>>, edit: ?array}
     */
    public function answerForDocument(
        User $user,
        Document $document,
        string $question,
        bool $allowEdit = false,
        array $history = []
    ): array {
        return $this->generateAnswer($user, $question, $document, $question, $allowEdit, $history);
    }

    private function smallTalk(string $question): ?string
    {
        $q = mb_strtolower(trim($question));

        if (preg_match('/^(hi|hello|hey|good\s?(morning|afternoon|evening)|kumusta|magandang\s?\w*)\b/', $q)) {
            return "Hello! I'm Lightning, PANELCO III's document assistant. Ask me anything — about your uploaded documents, or any general question you have.";
        }

        if (preg_match('/who are you|what are you|your name|about yourself/', $q)) {
            return "I'm Lightning, the SmartDocs AI assistant. I can answer questions about your uploaded documents with cited sources, and I can also help with general questions, summaries, translations, and more.";
        }

        if (preg_match('/thank|thanks|salamat/', $q)) {
            return "You're welcome! Anything else I can help with?";
        }

        if (preg_match('/\bhelp\b|what can you do|how do (i|you) (use|work)/', $q)) {
            return "Here's what I can do:\n\n- **Answer questions** about your uploaded documents with clickable citations\n- **Summarize** documents with key highlights\n- **Extract action items**, owners, and deadlines\n- **Compare** two documents side by side\n- **Translate** content into English or Filipino\n- **Correct grammar** while preserving original meaning\n- **Answer general questions** when you don't need a specific document\n\nJust type your question and I'll get right to it.";
        }

        return null;
    }

    private function withFollowUpContext(Conversation $conversation, string $question): string
    {
        $isFollowUp = mb_strlen($question) < 60
            || preg_match('/\b(it|that|those|them|other|second|another|same|above)\b/i', $question);

        if (! $isFollowUp) {
            return $question;
        }

        $previous = $conversation->messages()->where('role', 'user')
            ->where('content', '!=', $question)
            ->latest()->first();

        if (! $previous) {
            return $question;
        }

        return $question . ' ' . $previous->content;
    }

    private function hasPendingTitleMatch($user, string $question, ?int $documentId = null): bool
    {
        if ($documentId !== null) {
            return Document::whereKey($documentId)
                ->whereIn('processing_status', ['pending', 'processing'])
                ->exists();
        }

        $terms = app(DocumentRetrievalService::class)->terms($question);
        if (empty($terms)) {
            return false;
        }

        $query = Document::whereIn('processing_status', ['pending', 'processing']);
        if ($user->role === User::ROLE_EMPLOYEE) {
            $query->where('uploaded_by', $user->id);
        } elseif (! $user->isAdmin()) {
            $allowedDeptIds = $user->departments()->pluck('departments.id')
                ->push($user->department_id)->filter()->unique()->values();
            $query->where(function ($q) use ($user, $allowedDeptIds) {
                $q->where('uploaded_by', $user->id)
                    ->orWhereIn('department_id', $allowedDeptIds)
                    ->orWhereNull('department_id')
                    ->orWhereIn('id', $user->authorizedDocuments()->pluck('documents.id'));
            });
        }

        foreach ($terms as $term) {
            if ((clone $query)->where(function ($w) use ($term) {
                $w->where('title', 'like', "%{$term}%")
                    ->orWhere('original_filename', 'like', "%{$term}%");
            })->exists()) {
                return true;
            }
        }

        return false;
    }
}
