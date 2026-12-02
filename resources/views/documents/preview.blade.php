@extends('layouts.app')

@section('content')
<div class="p3-preview-shell d-flex flex-column" style="height:calc(100vh - 7rem)">
    {{-- Breadcrumb, title and actions (audit P3-12) --}}
    @php $folder = $document->category ?? $document->suggestedCategory; @endphp
    <nav aria-label="Breadcrumb" class="p3-meta mb-1 p3-truncate">
        <a href="{{ route('documents.library') }}" class="text-reset">Library</a>
        @if($folder) <span aria-hidden="true">/</span> <a href="{{ route('folders.show', $folder) }}" class="text-reset">{{ $folder->name }}</a>@endif
    </nav>
    <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
        <h1 class="p3-page-title p3-truncate" title="{{ $document->display_title }}">{{ $document->display_title }}</h1>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="{{ route('documents.download', $document) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download me-1" aria-hidden="true"></i>Download</a>
            @can('update', $document)
                <a href="{{ route('documents.edit', $document) }}" class="btn btn-sm btn-outline-secondary">Edit details</a>
                <a href="{{ route('documents.edit-content', $document) }}" class="btn btn-sm btn-success"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit document</a>
            @endcan
        </div>
    </div>
    <div class="p3-preview-stage flex-grow-1 position-relative rounded-3 overflow-hidden">

        @if($previewError !== null)
            <div class="d-flex align-items-center justify-content-center h-100 p-4">
                <div class="alert alert-warning border-0 shadow-sm text-center" style="max-width:520px;border-radius:var(--radius-lg)">
                    <i class="bi bi-exclamation-triangle-fill d-block mb-2" style="font-size:var(--fs-display);color:var(--warn)"></i>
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

@vite('resources/css/pages/documents-preview.css')
@endsection
