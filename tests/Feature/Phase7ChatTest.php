<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\MessageSource;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\NullAiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FakeChatAiProvider implements AiProvider
{
    public function available(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'fake-chat';
    }

    public function analyze(string $text): ?array
    {
        return null;
    }

    public function classify(string $text, array $categoryNames): ?array
    {
        return null;
    }

    public function answer(string $question, array $passages, array $history = []): ?string
    {
        return 'Generated answer from '.count($passages).' passages.';
    }
}

class Phase7ChatTest extends TestCase
{
    use RefreshDatabase;

    private function completedDoc(User $uploader, string $title, string $text): Document
    {
        $doc = Document::create([
            'uploaded_by' => $uploader->id,
            'title' => $title,
            'original_filename' => $title.'.txt',
            'storage_path' => 'documents/x.txt',
            'mime_type' => 'text/plain',
            'file_size' => strlen($text),
            'department_id' => $uploader->department_id,
            'processing_status' => 'completed',
            'extracted_text' => $text,
        ]);
        $doc->chunks()->create(['chunk_index' => 0, 'content' => $text, 'page_number' => 2]);

        return $doc;
    }

    public function test_empty_library_message(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();

        $response = $this->actingAs($emp)->post(route('chat.store'), ['question' => 'Find the latest maintenance report']);

        $response->assertRedirect();
        $conv = Conversation::where('user_id', $emp->id)->first();
        $this->assertNotNull($conv);
        $assistant = $conv->messages()->where('role', 'assistant')->first();
        $this->assertEquals(
            'No documents have been uploaded yet. Please upload a document before asking questions about stored files.',
            $assistant->content
        );
        $this->assertEquals(0, MessageSource::count());
    }

    public function test_no_match_message(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $this->completedDoc($emp, 'Holiday Memo', 'Please be informed about the holiday schedule');

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'damaged transformer substation explosion']);

        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        $this->assertStringContainsString("couldn't find relevant information", $assistant->content);
        $this->assertEquals(0, MessageSource::count());
    }

    public function test_extractive_answer_cites_real_chunks(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $doc = $this->completedDoc($emp, 'Transformer Report', 'The damaged transformer was replaced by the crew');

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'What happened to the damaged transformer?']);

        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        $this->assertStringContainsString('damaged transformer was replaced', strtolower($assistant->content));

        $sources = MessageSource::query()->where('chat_message_id', $assistant->id)->with('document')->get();
        $this->assertGreaterThanOrEqual(1, $sources->count());
        foreach ($sources as $src) {
            $this->assertEquals($doc->id, $src->document_id);
            $this->assertEquals('Transformer Report', $src->document->title);
            $this->assertNotNull($src->document_chunk_id);
            $this->assertEquals(2, $src->page_number);
        }
    }

    public function test_generative_answer_with_ai(): void
    {
        $this->seed();
        app()->instance(AiProvider::class, new FakeChatAiProvider);
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $this->completedDoc($emp, 'Transformer Report', 'The damaged transformer was replaced by the crew');

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'damaged transformer?']);

        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        $this->assertStringContainsString('Generated answer from', $assistant->content);
        $this->assertGreaterThanOrEqual(1, MessageSource::count());
    }

    public function test_document_context_limits_lightning_search_to_selected_document(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->first();
        $target = $this->completedDoc($employee, 'Selected Transformer Report', 'Selected transformer was repaired by the crew');
        $other = $this->completedDoc($employee, 'Other Transformer Report', 'Other transformer was replaced by a separate crew');

        $this->actingAs($employee)->get(route('chat.index', ['document_id' => $target->id]))
            ->assertOk()
            ->assertSee('Searching only:')
            ->assertSee('Selected Transformer Report');

        $this->post(route('chat.store'), [
            'document_id' => $target->id,
            'question' => 'Provide a concise vertical summary.',
        ])->assertRedirect();

        $conversation = Conversation::firstOrFail();
        $this->assertEquals($target->id, $conversation->document_id);
        $sourceDocumentIds = $conversation->messages()->where('role', 'assistant')
            ->first()->sources->pluck('document_id')->unique()->all();
        $this->assertEquals([$target->id], $sourceDocumentIds);
        $this->assertNotContains($other->id, $sourceDocumentIds);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_EMPLOYEE]))
            ->get(route('chat.index', ['document_id' => $target->id]))
            ->assertForbidden();

        $this->post(route('chat.store'), [
            'document_id' => $target->id,
            'question' => 'What happened to the transformer?',
        ])->assertForbidden();
    }

    public function test_comparison_uses_both_selected_documents_and_cites_each(): void
    {
        $this->seed();
        app()->instance(AiProvider::class, new FakeChatAiProvider);
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $first = $this->completedDoc($employee, 'Transformer Inspection', 'The transformer oil test found elevated moisture.');
        $second = $this->completedDoc($employee, 'Transformer Repair', 'The repair crew replaced the transformer insulation.');
        $unselected = $this->completedDoc($employee, 'Transformer Outage', 'The transformer outage lasted two hours.');

        $this->actingAs($employee)->post(route('chat.store'), [
            'document_id' => $first->id,
            'comparison_document_id' => $second->id,
            'question' => 'Compare the transformer findings.',
        ])->assertRedirect();

        $conversation = Conversation::firstOrFail();
        $this->assertSame($first->id, $conversation->document_id);
        $this->assertSame($second->id, $conversation->comparison_document_id);
        $this->assertSame($second->id, $conversation->comparisonDocument->id);
        $assistant = $conversation->messages()->where('role', 'assistant')->firstOrFail();
        $this->assertSame('Generated answer from 2 passages.', $assistant->content);
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $assistant->sources->pluck('document_id')->unique()->all()
        );
        $this->assertNotContains($unselected->id, $assistant->sources->pluck('document_id')->all());

        $this->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee('Transformer Inspection')
            ->assertSee('Transformer Repair');
    }

    public function test_comparison_rejects_the_same_document_twice(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $document = $this->completedDoc($employee, 'Transformer Report', 'Transformer repair complete.');

        $this->actingAs($employee)->post(route('chat.store'), [
            'document_id' => $document->id,
            'comparison_document_id' => $document->id,
            'question' => 'Compare the transformer findings.',
        ])->assertSessionHasErrors('comparison_document_id');

        $this->assertSame(0, Conversation::count());
    }

    public function test_comparison_rejects_documents_the_user_cannot_access(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $otherEmployee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $first = $this->completedDoc($employee, 'My Transformer Report', 'My transformer was repaired.');
        $restricted = $this->completedDoc($otherEmployee, 'Restricted Transformer Report', 'Restricted transformer details.');

        $this->actingAs($employee)->post(route('chat.store'), [
            'document_id' => $first->id,
            'comparison_document_id' => $restricted->id,
            'question' => 'Compare the transformer findings.',
        ])->assertForbidden();

        $this->assertSame(0, Conversation::count());
        $this->actingAs($employee)->get(route('chat.index'))
            ->assertOk()
            ->assertSee('My Transformer Report')
            ->assertDontSee('Restricted Transformer Report');
    }

    public function test_comparison_without_ai_returns_passages_and_cites_both_files(): void
    {
        $this->seed();
        app()->instance(AiProvider::class, new NullAiProvider);
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $first = $this->completedDoc($employee, 'Inspection Report', 'Inspection documented increased transformer vibration.');
        $second = $this->completedDoc($employee, 'Repair Report', 'Repair reduced transformer vibration after bearing replacement.');

        $this->actingAs($employee)->post(route('chat.store'), [
            'document_id' => $first->id,
            'comparison_document_id' => $second->id,
            'question' => 'Compare transformer vibration.',
        ])->assertRedirect();

        $assistant = Conversation::firstOrFail()->messages()->where('role', 'assistant')->firstOrFail();
        $this->assertStringContainsString('couldn\'t generate a comparison', $assistant->content);
        $this->assertStringContainsString('Inspection Report', $assistant->content);
        $this->assertStringContainsString('Repair Report', $assistant->content);
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $assistant->sources->pluck('document_id')->unique()->all()
        );
    }

    public function test_comparison_follow_up_is_blocked_if_a_selected_document_is_deleted(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $first = $this->completedDoc($employee, 'First Transformer Report', 'Transformer inspection was completed.');
        $second = $this->completedDoc($employee, 'Second Transformer Report', 'Transformer repairs were completed.');
        $this->actingAs($employee)->post(route('chat.store'), [
            'document_id' => $first->id,
            'comparison_document_id' => $second->id,
            'question' => 'Compare these transformer reports.',
        ])->assertRedirect();
        $conversation = Conversation::firstOrFail();
        $second->delete();

        $this->post(route('chat.ask', $conversation), ['question' => 'What about the results?'])
            ->assertSessionHasErrors('question');

        $this->assertSame(2, $conversation->messages()->count());
    }

    public function test_pending_title_match_message(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        Document::create([
            'uploaded_by' => $emp->id,
            'title' => 'Transformer inspection notes',
            'original_filename' => 't.txt',
            'storage_path' => 'documents/t.txt',
            'mime_type' => 'text/plain',
            'file_size' => 5,
            'department_id' => $emp->department_id,
            'processing_status' => 'pending',
        ]);

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'transformer inspection notes?']);

        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        $this->assertStringContainsString('still being processed', $assistant->content);
    }

    public function test_pending_document_hint_does_not_disclose_another_employees_document(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->first();
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $employee->department_id,
        ]);
        $this->completedDoc($employee, 'Ordinary memo', 'General office schedule was shared with staff.');
        Document::create([
            'uploaded_by' => $otherEmployee->id,
            'title' => 'Confidential transformer inspection',
            'original_filename' => 'confidential.txt',
            'storage_path' => 'documents/confidential.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
            'department_id' => $employee->department_id,
            'processing_status' => 'pending',
        ]);

        $this->actingAs($employee)->post(route('chat.store'), [
            'question' => 'confidential transformer inspection',
        ])->assertRedirect();

        $assistant = Conversation::firstOrFail()->messages()->where('role', 'assistant')->firstOrFail();
        $this->assertStringNotContainsString('still being processed', $assistant->content);
        $this->assertStringNotContainsString('confidential', strtolower($assistant->content));
        $this->assertStringContainsString("couldn't find relevant information", $assistant->content);
    }

    public function test_conversation_isolation(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $manager = User::where('email', 'manager@panelco3.local')->first();
        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'anything here?']);
        $conv = Conversation::first();

        $this->actingAs($manager)->get(route('chat.show', $conv))->assertForbidden();
        $this->actingAs($manager)->post(route('chat.ask', $conv), ['question' => 'hi'])->assertForbidden();
    }

    public function test_greetings_answered_without_search(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'hello']);
        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        $this->assertStringContainsString('Lightning', $assistant->content);
        $this->assertEquals(0, MessageSource::count());

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'Who are you?']);
        $assistant = Conversation::orderByDesc('id')->first()->messages()->where('role', 'assistant')->first();
        $this->assertStringContainsString('only the documents you are authorized to access', $assistant->content);
    }

    public function test_no_matching_documents_never_falls_back_to_general_knowledge(): void
    {
        $this->seed();
        app()->instance(AiProvider::class, new FakeChatAiProvider);
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $this->completedDoc($emp, 'Transformer Report', 'The damaged transformer was replaced by the crew');

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'What is the capital of France?']);

        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        $this->assertStringNotContainsString('Generated answer', $assistant->content);
        $this->assertStringContainsString("couldn't find relevant information", $assistant->content);
        $this->assertEquals(0, MessageSource::count());
    }

    public function test_vague_question_asks_for_clarification(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();

        // With no documents at all the assistant says so first; vagueness is checked once documents exist.
        $this->completedDoc($emp, 'Transformer Report', 'The damaged transformer was replaced by the crew');
        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'what?']);
        $assistant = Conversation::first()->messages()->where('role', 'assistant')->first();
        // A one-word question must not produce an invented answer: either ask for detail or say nothing was found.
        $this->assertMatchesRegularExpression('/more specific|couldn\'t find relevant information/', $assistant->content);
        $this->assertEquals(0, MessageSource::count());
    }

    public function test_follow_up_inherits_previous_context(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $doc = Document::create([
            'uploaded_by' => $emp->id,
            'title' => 'Transformer Report',
            'original_filename' => 't.txt',
            'storage_path' => 'documents/x.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
            'department_id' => $emp->department_id,
            'processing_status' => 'completed',
            'extracted_text' => 'The damaged transformer was replaced by the crew',
        ]);
        $doc->chunks()->create(['chunk_index' => 0, 'content' => 'The damaged transformer was replaced by the crew', 'page_number' => 1]);

        $this->actingAs($emp)->post(route('chat.store'), ['question' => 'Tell me about the damaged transformer']);
        $conv = Conversation::first();
        // Bare follow-up with no searchable terms of its own still finds evidence via context.
        $this->actingAs($emp)->post(route('chat.ask', $conv), ['question' => 'and the dates?']);

        $last = $conv->messages()->where('role', 'assistant')->latest('id')->first();
        $this->assertStringContainsString('transformer', strtolower($last->content));
    }

    public function test_edit_request_in_chat_does_not_change_the_document(): void
    {
        $this->seed();
        Storage::fake('private');
        app()->instance(AiProvider::class, new FakeChatAiProvider);
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $text = 'The annual budget covers the substation budget.';
        $doc = $this->completedDoc($emp, 'Budget Memo', $text);
        Storage::disk('private')->put('documents/x.txt', $text);
        $doc->forceFill(['file_hash' => hash('sha256', $text), 'version_number' => 1])->save();
        $versions = DocumentVersion::count();
        $question = 'Replace "budget" with "allocation" in this document';

        $this->actingAs($emp)->postJson(route('documents.ask', $doc), ['question' => $question])
            ->assertOk()
            ->assertJsonStructure(['answer']);
        // Document-scoped chat is where the old edit path ran.
        $this->post(route('chat.store'), ['document_id' => $doc->id, 'question' => $question])
            ->assertRedirect();

        $doc->refresh();
        $this->assertSame(hash('sha256', $text), $doc->file_hash);
        $this->assertSame(1, (int) $doc->version_number);
        $this->assertSame($text, $doc->extracted_text);
        $this->assertSame($text, $doc->chunks()->first()->content);
        $this->assertSame($text, Storage::disk('private')->get($doc->storage_path));
        $this->assertSame($versions, DocumentVersion::count());
    }

    public function test_chat_index_shows_suggestion_chips(): void
    {
        $this->seed();
        $emp = User::where('email', 'employee@panelco3.local')->first();

        $this->actingAs($emp)->get(route('chat.index', ['q' => 'Summarize it']))
            ->assertOk()
            ->assertSee('Find transformer maintenance docs')
            ->assertSee('Extract action items and deadlines')
            ->assertSee('Translate report to Filipino');
    }

    public function test_document_chat_reads_every_indexed_chunk(): void
    {
        $this->seed();
        $this->app->bind(AiProvider::class, fn () => new class extends FakeChatAiProvider
        {
            public function answer(string $question, array $passages, array $history = []): ?string
            {
                return implode("
", array_column($passages, 'excerpt'));
            }
        });
        $emp = User::where('email', 'employee@panelco3.local')->first();
        $doc = Document::create([
            'uploaded_by' => $emp->id,
            'title' => 'Daily Time Record',
            'original_filename' => 'Daily Time Record.docx',
            'storage_path' => 'documents/daily-time-record.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 12,
            'processing_status' => 'completed',
        ]);
        foreach (range(1, 8) as $index) {
            $doc->chunks()->create([
                'chunk_index' => $index,
                'content' => $index === 7 ? 'CHUNK_SEVEN_MARKER ' . str_repeat('delta ', 100) : str_repeat('filler ', 100),
                'page_number' => $index,
            ]);
        }

        $this->actingAs($emp)->postJson(route('documents.ask', $doc), ['question' => 'What is in this document'])
            ->assertOk()
            ->assertSee('CHUNK_SEVEN_MARKER', false);
    }
}
