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
                $allConvs = \App\Models\Conversation::where('user_id', auth()->id())->latest('updated_at')->limit(30)->get();
                $historyGroup = fn ($c) => $c->updated_at?->isToday() ? 'Today' : ($c->updated_at?->greaterThanOrEqualTo(now()->subDays(7)) ? 'This week' : 'Older');
                $lastGroup = null;
            @endphp
            @if($allConvs->count())
            @foreach($allConvs as $c)
            @if($historyGroup($c) !== $lastGroup)
                @php $lastGroup = $historyGroup($c); @endphp
                <div class="lg-sidebar-section">{{ $lastGroup }}</div>
            @endif
            <div class="lg-conv-item {{ $c->id === $conversation->id ? 'active' : '' }}" style="display:flex;align-items:center">
                <a href="{{ route('chat.show', $c) }}" class="text-decoration-none flex-fill overflow-hidden" style="color:inherit;display:flex;align-items:center;gap:.4rem;overflow:hidden">
                    <span>{{ \Illuminate\Support\Str::limit($c->title, 32, '…') }}</span>
                </a>
                @if($c->id === $conversation->id)
                <details class="lg-rename">
                    <summary class="lg-conv-delete" title="Rename" aria-label="Rename this conversation"><i class="bi bi-pencil"></i></summary>
                    <form method="POST" action="{{ route('chat.rename', $c) }}" class="lg-rename-form">
                        @csrf @method('PATCH')
                        <input name="title" value="{{ $c->title }}" maxlength="120" required class="form-control form-control-sm" aria-label="Conversation name">
                        <button class="btn btn-sm btn-success">Save</button>
                    </form>
                </details>
                @endif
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
            <a href="{{ route('dashboard') }}" class="lg-new-btn lg-back-btn"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to dashboard</a>
        </div>
    </aside>

    {{-- ── THREAD ── --}}
    <div class="lg-thread" id="main-content" tabindex="-1">
        <div class="p3-topbar px-3 px-md-4 py-2"><span id="p3DateTime" class="small fw-semibold text-muted d-none d-sm-inline text-nowrap"></span></div>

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
                        <div class="lg-msg-time text-end">{{ $msg->created_at->format('d M Y, H:i') }}</div>
                    </div>
                </div>
                @else
                <div class="lg-msg-ai mb-2">
                    <div class="lg-ai-ico"><i class="bi bi-lightning-charge-fill"></i></div>
                    <div>
                        <div class="lg-msg-ai-body">
                            @php
                                $srcCount = $msg->sources->count();
                                $answerHtml = \App\Support\MarkdownLite::render($msg->content);
                                if ($srcCount) {
                                    $answerHtml = preg_replace_callback('/\[(\d{1,2})\]/', fn ($m) => (int) $m[1] >= 1 && (int) $m[1] <= $srcCount
                                        ? '<a href="#src-' . $msg->id . '-' . $m[1] . '" class="lg-cite">[' . $m[1] . ']</a>' : $m[0], $answerHtml);
                                }
                            @endphp
                            {!! $answerHtml !!}
                            <div class="lg-msg-time">{{ $msg->created_at->format('d M Y, H:i') }}</div>
                        </div>
                        @if($msg->sources->isNotEmpty())
                        {{-- Compact numbered sources, first three shown (audit P3-15) --}}
                        <div class="lg-sources">
                            <div class="lg-sources-label">Sources</div>
                            <ol class="lg-src-list">
                                @foreach($msg->sources as $i => $src)
                                    @if($i === 3)
                                        </ol>
                                        <details class="lg-src-more"><summary>Show {{ $msg->sources->count() - 3 }} more</summary><ol class="lg-src-list" start="4">
                                    @endif
                                    <li id="src-{{ $msg->id }}-{{ $i + 1 }}">
                                        @can('view', $src->document)
                                            <a href="{{ route('documents.edit-content', $src->document) }}?excerpt={{ urlencode(mb_substr($src->supporting_excerpt ?? '', 0, 120)) }}" class="lg-src-link" title="{{ $src->supporting_excerpt }}">
                                                <span class="p3-truncate">{{ $src->document->display_title }}@if($src->page_number), p.{{ $src->page_number }}@endif</span>
                                            </a>
                                            @if($src->supporting_excerpt)<div class="p3-meta p3-truncate">“{{ $src->supporting_excerpt }}”</div>@endif
                                        @else
                                            <span class="text-muted"><i class="bi bi-lock me-1" aria-hidden="true"></i>Document no longer accessible</span>
                                        @endcan
                                    </li>
                                    @if($i >= 3 && $loop->last)
                                        </ol></details>
                                    @endif
                                @endforeach
                            @if($msg->sources->count() <= 3)
                            </ol>
                            @endif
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



