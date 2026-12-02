@extends('layouts.chat')
@section('content')
@vite('resources/css/pages/chat-show.css')

<div id="lgThreadPage">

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
            @php
                $allConvs = \App\Models\Conversation::where('user_id', auth()->id())->latest()->limit(30)->get();
            @endphp
            @if($allConvs->count())
            <div class="lg-sidebar-section">Recents</div>
            @foreach($allConvs as $c)
            <div class="lg-conv-item {{ $c->id === $conversation->id ? 'active' : '' }}" style="display:flex;align-items:center">
                <a href="{{ route('chat.show', $c) }}" class="text-decoration-none flex-fill overflow-hidden" style="color:inherit;display:flex;align-items:center;gap:.4rem;overflow:hidden">
                    <span>{{ \Illuminate\Support\Str::limit($c->title, 32, '…') }}</span>
                </a>
                <form method="POST" action="{{ route('chat.destroy', $c) }}" style="margin:0">
                    @csrf @method('DELETE')
                    <button type="submit" class="lg-conv-delete" title="Delete" onclick="return confirm('Delete this conversation?')">
                        <i class="bi bi-trash3"></i>
                    </button>
                </form>
            </div>
            @endforeach
            @endif
        </div>

        <div class="lg-sidebar-foot">
            <a href="{{ route('dashboard') }}" class="lg-new-btn" style="color:var(--ink-3);font-size:var(--fs-table)">
                <i class="bi bi-arrow-left"></i> Back to P-ARCHIVE
            </a>
        </div>
    </aside>

    {{-- ── THREAD ── --}}
    <div class="lg-thread">

        {{-- Messages --}}
        <div class="lg-messages" id="lgMessages" aria-live="polite">
            <div class="lg-msg-wrap">

                {{-- Document context banner --}}
                @if($conversation->document)
                <div class="lg-doc-banner mb-3">
                    <i class="bi bi-file-earmark-lock" style="color:var(--brand);flex:0 0 auto"></i>
                    <span>Scoped to <strong style="color:var(--ink)">{{ $conversation->document->display_title }}</strong>
                    @if($conversation->comparisonDocument) vs <strong style="color:var(--ink)">{{ $conversation->comparisonDocument->display_title }}</strong>@endif
                    </span>
                    <a href="{{ route('documents.edit-content', $conversation->document) }}" class="ms-auto">View</a>
                </div>
                @endif

                {{-- Messages --}}
                @foreach($conversation->messages as $msg)
                @if($msg->role === 'user')
                <div class="lg-msg-user">
                    <div>
                        <div class="lg-msg-user-bubble">{{ $msg->content }}</div>
                        <div class="lg-msg-time text-end">{{ $msg->created_at->format('g:i A') }}</div>
                    </div>
                </div>
                @else
                <div class="lg-msg-ai mb-2">
                    <div class="lg-ai-ico"><i class="bi bi-lightning-charge-fill"></i></div>
                    <div>
                        <div class="lg-msg-ai-body">
                            {!! \App\Support\MarkdownLite::render($msg->content) !!}
                            <div class="lg-msg-time">{{ $msg->created_at->format('g:i A') }}</div>
                        </div>
                        @if($msg->sources->isNotEmpty())
                        <div class="lg-sources">
                            <div class="lg-sources-label"><i class="bi bi-link-45deg me-1"></i>Sources</div>
                            @foreach($msg->sources as $src)
                                @can('view', $src->document)
                                <a href="{{ route('documents.edit-content', $src->document) }}?excerpt={{ urlencode(mb_substr($src->supporting_excerpt ?? '', 0, 120)) }}" class="lg-source-card">
                                    <div class="lg-source-title">
                                        <i class="bi bi-file-earmark-text"></i>
                                        {{ $src->document->display_title }}
                                        @if($src->page_number) · p.{{ $src->page_number }}@endif
                                        <i class="bi bi-box-arrow-up-right ms-auto" style="font-size:var(--fs-meta);color:var(--ink-3)"></i>
                                    </div>
                                    @if($src->supporting_excerpt)
                                    <div class="lg-source-excerpt">"{{ $src->supporting_excerpt }}"</div>
                                    @endif
                                </a>
                                @else
                                <div class="lg-source-card" style="cursor:default">
                                    <div class="lg-source-title" style="color:var(--ink-3)"><i class="bi bi-lock"></i> Document no longer accessible</div>
                                </div>
                                @endcan
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
                @endif
                @endforeach

            </div>
        </div>

        {{-- Composer --}}
        <div class="lg-composer-area">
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
            <form method="POST" action="{{ route('chat.ask', $conversation) }}" id="lgAskForm">
                @csrf
                <div class="lg-composer">
                    <div class="lg-composer-inner">
                        <button type="button" class="lg-plus-btn" aria-label="Attach" title="Attach">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                        <textarea name="question" id="lgInput" rows="1" maxlength="2000" required
                                  placeholder="Ask a follow-up…"
                                  autocomplete="off" aria-label="Ask a follow-up"></textarea>
                        <button type="submit" class="lg-send-btn" id="lgSendBtn" aria-label="Send">
                            <i class="bi bi-arrow-up-short" style="font-size:var(--fs-page)"></i>
                        </button>
                    </div>
                </div>
            </form>
            <div class="lg-footnote">Lightning AI answers strictly from your authorized documents.</div>
        </div>

    </div>{{-- /lg-thread --}}
</div>{{-- /lgThreadPage --}}

<script>
(function () {
    /* Scroll to bottom */
    var msgs = document.getElementById('lgMessages');
    if (msgs) msgs.scrollTop = msgs.scrollHeight;

    /* Auto-grow textarea */
    var input = document.getElementById('lgInput');
    if (input) {
        input.addEventListener('input', function() {
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 180) + 'px';
        });
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                document.getElementById('lgAskForm').requestSubmit();
            }
        });
    }

    /* Loading state */
    var form = document.getElementById('lgAskForm');
    var btn  = document.getElementById('lgSendBtn');
    if (form) {
        form.addEventListener('submit', function() {
            if (!input || !input.value.trim()) return;
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width:13px;height:13px" role="status" aria-hidden="true"></span>';
            }
            /* Append a typing indicator */
            var wrap = document.querySelector('.lg-msg-wrap');
            if (wrap) {
                var typing = document.createElement('div');
                typing.className = 'lg-msg-ai mb-2';
                typing.id = 'lgTyping';
                typing.innerHTML = '<div class="lg-ai-ico"><i class="bi bi-lightning-charge-fill"></i></div>'
                    + '<div class="lg-msg-ai-body" style="color:var(--ink-3);display:flex;align-items:center;gap:.5rem">'
                    + '<span class="spinner-border spinner-border-sm" style="width:13px;height:13px" role="status" aria-hidden="true"></span>'
                    + 'Searching your documents…</div>';
                wrap.appendChild(typing);
                if (msgs) msgs.scrollTop = msgs.scrollHeight;
            }
        });
    }
})();
</script>
@endsection



