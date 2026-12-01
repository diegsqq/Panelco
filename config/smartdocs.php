<?php

return [
    'upload' => [
        'max_kb' => 1048576,
        'allowed_mimes' => [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain',
            'image/png',
            'image/jpeg',
        ],
        'allowed_extensions' => ['pdf', 'docx', 'txt', 'png', 'jpg', 'jpeg'],
    ],

    // OCR binary for scanned documents / image uploads.
    // Requires Tesseract OCR installed (IT approval on managed PCs).
    // Leave null to auto-detect `tesseract` on PATH.
    'ocr' => [
        'binary' => env('OCR_BINARY'),
        'pdf_renderer_binary' => env('PDF_RENDERER_BINARY'),
    ],

    'chunk' => [
        // Target words per retrieval chunk.
        'words' => 200,
    ],

    'retrieval' => [
        // Max passages handed to the AI per question.
        'limit' => 12,
        // Minimum relevance score; below this the system answers
        // "no match" instead of generating an unsupported answer.
        'min_score' => 2,
        // Characters of supporting excerpt shown per citation.
        'excerpt_chars' => 1200,
        // Full text handed to the AI for document-scoped questions.
        'full_document_chars' => (int) env('SMARTDOCS_FULL_DOCUMENT_CHARS', 48000),
    ],

    // Phase 5: AI provider settings (no keys committed; approval required).
    'ai' => [
        'provider' => env('AI_PROVIDER', 'none'),
        'model' => env('AI_MODEL', ''),
    ],
];
