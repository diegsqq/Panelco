<?php

namespace Tests\Feature;

use App\Services\Ai\OpenAiCompatibleProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiCompatibleProviderTest extends TestCase
{
    public function test_answer_instructions_support_grounded_summary_and_corrections(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [
                    ['message' => ['content' => "**Document Summary**\nA supported summary. [1]"]],
                ],
            ]),
        ]);

        $provider = new OpenAiCompatibleProvider('https://ai.example.test/v1', 'test-key', 'test-model');
        $answer = $provider->answer('Summarize and correct the action', [
            ['title' => 'Maintenance Report', 'page' => 1, 'excerpt' => 'The crew repaired the damaged transformer.'],
        ]);

        // The prompt was rewritten in b6fe5da to ask for plain markdown instead of JSON.
        $this->assertStringContainsString('A supported summary. [1]', (string) $answer);
        Http::assertSent(function (Request $request): bool {
            $system = $request->data()['messages'][0]['content'];

            // Grounding rules that must survive any prompt rewrite.
            return str_contains($system, 'cite the source label')
                && str_contains($system, 'Never invent facts')
                && str_contains($system, 'say so plainly')
                && str_contains($system, 'preserve names, dates, and meaning')
                && str_contains($system, 'preserve original facts')
                && str_contains($system, 'name the source document')
                // Documents only (decision 2 Dec 2026).
                && str_contains($system, 'Do not answer from general knowledge')
                // Short, direct answers (audit P3-32).
                && str_contains($system, 'Start with the direct answer')
                && str_contains($system, 'leave out any section you have nothing for')
                && ! str_contains($system, 'answer general knowledge questions');
        });
    }
}
