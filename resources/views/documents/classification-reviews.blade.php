@extends('layouts.app')
@section('content')
<div>
    <x-page-header title="Review queue" :description="$documents->total() . ' ' . \Illuminate\Support\Str::plural('document', $documents->total()) . ' with a suggested category or department to check.'" />

    @error('classification')<div class="alert alert-danger">{{ $message }}</div>@enderror
    @error('department_id')<div class="alert alert-danger">{{ $message }}</div>@enderror

    <div class="p3-list">
        @forelse ($documents as $document)
            <div class="p3-list-row">
                <div class="p3-list-main">
                    {{-- The suggestion is what is being reviewed, so it leads the row (audit P3-20). --}}
                    <div class="p3-list-title">
                        @if($document->suggestedCategory){{ $document->suggestedCategory->name }}@endif
                        @if($document->suggestedCategory && $document->suggestedDepartment)<span class="text-muted fw-normal"> · </span>@endif
                        @if($document->suggestedDepartment){{ $document->suggestedDepartment->name }}@endif
                    </div>
                    <div class="p3-meta p3-truncate" title="{{ $document->display_title }}">
                        <a href="{{ route('documents.edit-content', $document) }}" class="text-reset">{{ $document->display_title }}</a>
                        · {{ $document->uploader?->name ?? 'Unknown uploader' }} · {{ $document->created_at->format('d M Y') }}
                    </div>
                </div>
                <div class="p3-list-actions">
                    <form method="POST" action="{{ route('documents.approve', $document) }}">
                        @csrf
                        @if($document->suggested_category_id)<input type="hidden" name="category_id" value="{{ $document->suggested_category_id }}">@endif
                        @if($document->suggested_department_id)<input type="hidden" name="department_id" value="{{ $document->suggested_department_id }}">@endif
                        <button class="btn btn-sm btn-success" aria-label="Accept suggestion for {{ $document->display_title }}"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Accept</button>
                    </form>
                    <a href="{{ route('documents.edit', $document) }}" class="btn btn-sm btn-outline-secondary" aria-label="Change category or department for {{ $document->display_title }}">Change</a>
                    <form method="POST" action="{{ route('documents.reject-classification', $document) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger" aria-label="Reject suggestion for {{ $document->display_title }}">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="p3-list-empty">No suggestions to review. New uploads appear here when P-ARCHIVE suggests a category or department.</div>
        @endforelse
    </div>
    <div class="mt-3">{{ $documents->links() }}</div>
</div>
@endsection
