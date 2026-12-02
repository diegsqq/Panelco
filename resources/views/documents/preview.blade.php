@extends('layouts.app')

@section('content')
<div class="p3-preview-shell d-flex flex-column" style="height:calc(100vh - 7rem)">
    <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
        <div class="d-flex align-items-center gap-2" style="min-width:0">
            <a href="{{ route('documents.library') }}" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-arrow-left me-1"></i>Library</a>
            <h1 class="h5 fw-bold mb-0 text-truncate" title="{{ $document->display_title }}">{{ $document->display_title }}</h1>
        </div>
        <a href="{{ route('documents.download', $document) }}" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-download me-1"></i>Download</a>
    </div>
    <div class="p3-preview-stage flex-grow-1 position-relative rounded-3 overflow-hidden">
        @can('update', $document)
        <a href="{{ route('documents.edit-content', $document) }}"
           class="p3-preview-edit"
           title="Edit document"
           aria-label="Edit document">
            <i class="bi bi-pencil-square"></i><span>Edit Document</span>
        </a>
        @endcan

        @if($previewError !== null)
            <div class="d-flex align-items-center justify-content-center h-100 p-4">
                <div class="alert alert-warning border-0 shadow-sm text-center" style="max-width:520px;border-radius:1rem">
                    <i class="bi bi-exclamation-triangle-fill d-block mb-2" style="font-size:2rem;color:var(--warn)"></i>
                    <h5 class="fw-bold mb-2">Preview unavailable</h5>
                    <p class="mb-3">{{ $previewError }}</p>
                    <a href="{{ route('documents.download', $document) }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download me-1"></i>Download file
                    </a>
                </div>
            </div>
        @elseif($previewType === 'pdf')
            <iframe src="{{ $previewSource }}" title="PDF preview of {{ $document->display_title }}" class="p3-preview-frame"></iframe>
        @elseif($previewType === 'image')
            <div class="h-100 w-100 d-flex align-items-center justify-content-center p-3 overflow-auto">
                <img src="{{ $previewSource }}" alt="Preview of {{ $document->display_title }}" class="img-fluid" style="max-height:100%">
            </div>
        @elseif($previewType === 'onlyoffice')
            <iframe src="{{ $previewSource }}" title="Document preview of {{ $document->display_title }}" class="p3-preview-frame"></iframe>
        @elseif($previewType === 'html')
            <iframe src="{{ $previewSource }}"
                    title="Document preview of {{ $document->display_title }}"
                    class="p3-preview-frame"
                    sandbox="allow-same-origin"></iframe>
        @elseif($previewType === 'text')
            <div class="h-100 overflow-auto p-4">
                <div class="p3-preview-text" style="max-width:950px;margin:0 auto">{{ $previewText }}</div>
            </div>
        @endif
    </div>
</div>

<style>
    .p3-preview-stage { min-height:0; background:#eef2ef; }
    .p3-preview-frame { width:100%; height:100%; border:0; display:block; background:#fff; }
    .p3-preview-edit {
        position:absolute;
        bottom:2.25rem;
        right:.75rem;
        z-index:20;
        display:inline-flex;
        align-items:center;
        gap:.4rem;
        padding:.45rem .8rem;
        border:1px solid var(--brand);
        border-radius:.65rem;
        background:var(--brand);
        color:#fff;
        font-size:.82rem;
        font-weight:700;
        text-decoration:none;
        box-shadow:0 .35rem 1rem rgba(0,80,40,.22);
    }
    .p3-preview-edit:hover { background:var(--brand-ink); border-color:var(--brand-ink); color:#fff; }
    html[data-theme="dark"] .p3-preview-edit { background:var(--brand); border-color:var(--brand); color:#fff; }
    html[data-theme="dark"] .p3-preview-edit:hover { background:var(--brand-ink); border-color:var(--brand-ink); }
    @media (max-width:575.98px) { .p3-preview-edit span { display:none; } }
    .p3-preview-text {
        white-space:pre-wrap;
        word-break:break-word;
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
        font-size:.9rem;
        line-height:1.65;
        background:#fff;
        border:1px solid var(--brand-line);
        border-radius:.9rem;
        padding:2rem;
        box-shadow:0 .35rem 1.5rem rgba(0,90,45,.06);
    }
    /* Follow the app's theme, not the OS: the OS setting turned the header dark in light mode. */
    html[data-theme="dark"] .p3-preview-stage { background:var(--canvas); }
    html[data-theme="dark"] .p3-preview-text { background:var(--surface); border-color:var(--line); color:var(--ink); }
</style>
@endsection
