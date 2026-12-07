@extends('layouts.app')

@section('content')
{{-- Real answers instead of a link directory (audit P3-30). The menu already links every page. --}}
<div class="p3-form-page">
    <x-page-header title="Help" description="Short answers to the questions people ask most. For anything else, contact the IT section." />

    @php
        $faq = [
            'Documents' => [
                ['How do I upload a document or a whole folder?',
                    'Go to <a href="' . route('documents.upload') . '">Upload</a>. Drag files onto the box, or use <b>Choose files</b> or <b>Choose folder</b>. P-ARCHIVE accepts PDF, DOCX, TXT, PNG and JPG. For a single file it suggests a title, folder and date; you can change them before you press <b>Upload</b>.'],
                ['Who can see my document?',
                    'New documents are private: only you and administrators can open them. Open the document in the <a href="' . route('documents.library') . '">Library</a> and use <b>Share access</b> to share it with specific people, with all employees, or with anyone who has the link. The Access column shows the current setting.'],
                ['Why did my file fail to process?',
                    'P-ARCHIVE reads each file so it can be searched. Reading fails when a PDF is damaged or password-protected, a scan has no text and image reading is not installed, or the file type is not supported. See the reason under <a href="' . route('queue.index') . '">Processing</a>, then use <b>Retry</b> or <b>Replace file</b>.'],
                ['What do the processing statuses mean?',
                    '<b>Waiting</b>: queued to be read. <b>Processing</b>: being read now. <b>Completed</b>: searchable and ready. <b>Failed</b>: could not be read; the reason is shown next to the file.'],
                ['I deleted a document by mistake. Can I get it back?',
                    'Yes. Deleted documents go to the Recycle bin with all their versions. Ask a manager or administrator to restore it.'],
            ],
            'Lightning AI' => [
                ['What can Lightning AI answer?',
                    'It answers only from documents you are allowed to open, and it cites the source for every answer. If your documents do not cover the question, it says so instead of guessing. Open it from <a href="' . route('chat.index') . '">Lightning AI</a> in the menu.'],
                ['How do I ask about one document only?',
                    'Open the document and choose <b>Ask Lightning AI</b>, or in Lightning AI choose <b>+</b> then <b>Choose from library</b> and pick the document. The chat then shows "Searching only:" with the document name.'],
            ],
            'Account' => [
                ['How do I change my password or turn on two-factor sign-in?',
                    'Go to <a href="' . route('settings.security') . '">Settings → Privacy and security</a>. Two-factor sign-in uses an authenticator app such as Google Authenticator; no text messages are needed.'],
                ['I forgot my password.',
                    'On the sign-in page choose <b>Forgot your password?</b> and send a reset request. An administrator reviews it and gives you a temporary password. You will be asked to choose a new one when you sign in.'],
            ],
        ];
    @endphp

    @foreach($faq as $section => $items)
        <h2 class="wd-section-title mt-4 mb-2">{{ $section }}</h2>
        <div class="p3-list">
            @foreach($items as [$q, $a])
                <details class="p3-faq">
                    <summary>{{ $q }}</summary>
                    <div class="p3-faq-answer">{!! $a !!}</div>
                </details>
            @endforeach
        </div>
    @endforeach

    <p class="p3-meta mt-4">Still stuck? Contact the IT section of PANELCO III and mention the page you were on and what you expected to happen.</p>
</div>
@endsection
