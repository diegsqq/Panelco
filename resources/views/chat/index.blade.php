@extends('layouts.chat')

@section('content')
@vite('resources/css/pages/chat-index.css')

<div id="lgPage">

    {{-- ── SIDEBAR ── --}}
    <aside class="lg-sidebar">
        <div class="lg-sidebar-top">
            <div class="lg-brand">
                <div class="lg-brand-ico"><i class="bi bi-lightning-charge-fill"></i></div>
                <span class="lg-brand-name">Ask Lightning AI</span>
            </div>
            <a href="{{ route('chat.index') }}" class="lg-new-btn">
                <i class="bi bi-plus-lg"></i> New chat
            </a>
        </div>

        <div class="lg-sidebar-body">
            @if($conversations->count())
            <div class="lg-sidebar-section">Recents</div>
            @foreach($conversations as $c)
            <a href="{{ route('chat.show', $c) }}" class="lg-conv-item">
                <span>{{ \Illuminate\Support\Str::limit($c->title, 36, '…') }}</span>
            </a>
            @endforeach
            @if($conversations->hasMorePages())
            <a href="{{ route('chat.index', ['page' => $conversations->currentPage() + 1]) }}" class="lg-conv-item lg-show-more">
                <i class="bi bi-chevron-down" style="font-size:var(--fs-meta)"></i> <span>Show more</span>
            </a>
            @endif
            @endif
        </div>

        <div class="lg-sidebar-foot">
            <a href="{{ route('dashboard') }}" class="lg-new-btn lg-back-btn" style="font-size:var(--fs-table)">
                <i class="bi bi-arrow-left"></i> Back to P-ARCHIVE
            </a>
        </div>
    </aside>

    {{-- ── MAIN ── --}}
    <main class="lg-main">
        <form method="POST" action="{{ route('chat.store') }}" id="lgForm">
            @csrf
            @if($document)<input type="hidden" name="document_id" value="{{ $document->id }}">
            <p class="p3-meta mb-2" style="text-align:center">Searching only: <b class="text-body">{{ $document->display_title }}</b> · <a href="{{ route('chat.index') }}">Search all documents</a></p>
            @endif

            {{-- Center content + composer as one centered block --}}
            <div class="lg-center">
                @if($document)
                <div class="lg-doc-banner">
                    <i class="bi bi-file-earmark-lock me-1"></i>
                    Asking about: <strong>{{ $document->display_title }}</strong>
                    <a href="{{ route('documents.edit-content', $document) }}" class="ms-2">View</a>
                </div>
                @endif
                <div class="lg-welcome">Where should we begin?</div>
                <div class="lg-kb-badge">
                    <i class="bi bi-database-check"></i>
                    <span>{{ number_format($availableDocuments->count()) }} document{{ $availableDocuments->count() !== 1 ? 's' : '' }} · {{ number_format($indexedChunkCount ?? 0) }} indexed passages ready</span>
                </div>

                {{-- Composer --}}
                <div class="lg-composer-wrap">
                    <div class="lg-composer-wrap-inner">
                        {{-- Plus popup menu --}}
                        <div class="lg-plus-menu" id="lgPlusMenu">
                            <button type="button" class="lg-plus-menu-item" id="lgChooseDoc">
                                <i class="bi bi-folder2-open"></i> Choose from library
                            </button>
                            <hr class="lg-plus-menu-sep">
                            <a href="{{ route('documents.upload') }}" class="lg-plus-menu-item">
                                <i class="bi bi-cloud-upload"></i> Upload a new document
                            </a>
                        </div>
                        <div class="lg-composer" style="width:100%">
                        <div class="lg-composer-top">
                            <button type="button" class="lg-plus-btn" aria-label="Attach" title="Attach">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                            <input name="question" id="lgQuestion" maxlength="2000" required
                                   placeholder="Ask Lightning AI about your documents…"
                                   value="{{ request('q') }}" autocomplete="off"
                                   aria-label="Ask Lightning AI">
                            <button type="submit" class="lg-send-btn" id="lgSendBtn" aria-label="Send">
                                <i class="bi bi-arrow-up-short" style="font-size:var(--fs-page)"></i>
                            </button>
                        </div>
                        @unless($document)
                        <div class="lg-composer-actions">
                            <select name="document_id" id="document_id" class="lg-doc-select" aria-label="Focus on a document (optional)">
                                <option value="">All accessible documents ({{ $availableDocuments->count() }})</option>
                                @foreach($availableDocuments as $item)
                                <option value="{{ $item->id }}" @selected((string)old('document_id') === (string)$item->id)>{{ \Illuminate\Support\Str::limit($item->display_title, 55) }}@if($item->category) ({{ $item->category->name }})@endif</option>
                                @endforeach
                            </select>
                            <select name="comparison_document_id" id="comparison_document_id" class="lg-doc-select" aria-label="Compare with (optional)">
                                <option value="">No comparison</option>
                                @foreach($availableDocuments as $item)
                                <option value="{{ $item->id }}" @selected((string)old('comparison_document_id') === (string)$item->id)>{{ \Illuminate\Support\Str::limit($item->display_title, 55) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endunless
                        </div>{{-- /lg-composer --}}
                    </div>{{-- /lg-composer-wrap-inner --}}

                    @if(!$document && ($recentDocuments ?? collect())->isNotEmpty())
                    <div class="lg-quick-docs" aria-label="Quick focus on recent documents">
                        <span class="lg-quick-label">Recent:</span>
                        @foreach($recentDocuments as $rdoc)
                        <button type="button" class="lg-quick-doc" data-doc-id="{{ $rdoc->id }}" title="{{ $rdoc->display_title }}">
                            <i class="bi bi-file-earmark-text"></i>
                            <span>{{ $rdoc->display_title }}</span>
                        </button>
                        @endforeach
                    </div>
                    @endif

                    {{-- Suggestion chips --}}
                    <div class="lg-chips">
                        @foreach([
                            ['ico'=>'bi-file-text',      'txt'=>'Summarize the latest report'],
                            ['ico'=>'bi-search',          'txt'=>'Find transformer maintenance docs'],
                            ['ico'=>'bi-list-check',      'txt'=>'Extract action items and deadlines'],
                            ['ico'=>'bi-arrow-left-right','txt'=>'Compare two documents'],
                            ['ico'=>'bi-translate',       'txt'=>'Translate report to Filipino'],
                        ] as $chip)
                        <button type="button" class="lg-chip" data-q="{{ $chip['txt'] }}">
                            <i class="bi {{ $chip['ico'] }}"></i>{{ $chip['txt'] }}
                        </button>
                        @endforeach
                    </div>

                    <div class="lg-footnote">Lightning AI answers strictly from your authorized documents with cited sources.</div>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
(function () {
    var form    = document.getElementById('lgForm');
    var input   = document.getElementById('lgQuestion');
    var sendBtn = document.getElementById('lgSendBtn');
    var plusBtn = document.getElementById('lgPlusBtn') || document.querySelector('.lg-plus-btn');
    var plusMenu = document.getElementById('lgPlusMenu');

    /* ── Plus menu toggle ── */
    if (plusBtn && plusMenu) {
        plusBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            plusMenu.classList.toggle('open');
        });
        document.addEventListener('click', function() {
            plusMenu.classList.remove('open');
        });
        plusMenu.addEventListener('click', function(e) { e.stopPropagation(); });
    }

    /* ── Choose from library: fills the document select ── */
    var chooseDoc = document.getElementById('lgChooseDoc');
    var docSelect = document.getElementById('document_id');
    if (chooseDoc && docSelect) {
        chooseDoc.addEventListener('click', function() {
            plusMenu.classList.remove('open');
            docSelect.closest('.lg-composer-actions').style.display = 'flex';
            docSelect.focus();
        });
    }

    /* ── Quick recent doc focus ── */
    var quickDocs = document.querySelectorAll('.lg-quick-doc');
    if (quickDocs.length && docSelect) {
        function syncQuickDocs() {
            quickDocs.forEach(function(btn) {
                btn.classList.toggle('active', docSelect.value === btn.dataset.docId);
            });
        }
        quickDocs.forEach(function(btn) {
            btn.addEventListener('click', function() {
                docSelect.value = (docSelect.value === btn.dataset.docId) ? '' : btn.dataset.docId;
                syncQuickDocs();
                if (input) input.focus();
            });
        });
        docSelect.addEventListener('change', syncQuickDocs);
        syncQuickDocs();
    }

    /* Chips fill the input and submit */
    document.querySelectorAll('.lg-chip').forEach(function(chip) {
        chip.addEventListener('click', function() {
            input.value = chip.dataset.q;
            input.focus();
        });
    });

    /* Enter submits */
    if (input) {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
        });
    }

    /* Loading state */
    if (form) {
        form.addEventListener('submit', function() {
            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width:14px;height:14px" role="status" aria-hidden="true"></span>';
            }
        });
    }
})();
</script>
@endsection
