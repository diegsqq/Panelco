<?php

namespace App\Services\Ai;

interface AiProvider
{
    public function available(): bool;

    public function name(): string;

    /**
     * @return array{summary: ?string, keywords: list<string>}|null
     */
    public function analyze(string $text): ?array;

    /**
     * @param  list<array{title: string, page: ?int, excerpt: string}>  $passages
     * @param  list<array{role: string, content: string}>  $history
     */
    public function answer(string $question, array $passages, array $history = []): ?string;

    /**
     * @param  list<string>  $categoryNames
     *
     * @return array{category: ?string, confidence: ?float}|null
     */
    public function classify(string $text, array $categoryNames): ?array;

    /**
     * Turn a natural-language edit instruction into a find/replace pair
     * using the document's own text (e.g. "change the student's name to
     * John" → search: current name in the document, replace: "John").
     *
     * @return array{search: string, replace: string}|null
     */
    public function planEdit(string $instruction, string $documentText): ?array;
}
