@extends('layouts.app')
@section('content')
@php
    $tabs = [
        null => ['Needs attention', $stats['pending'] + $stats['processing'] + $stats['failed']],
        'failed' => ['Failed', $stats['failed']],
        'processing' => ['Processing', $stats['processing']],
        'pending' => ['Waiting', $stats['pending']],
        'completed' => ['Completed', $stats['completed']],
    ];
@endphp
<div>
    <x-page-header title="Processing" description="Files being read and indexed so they can be searched and summarized." />

    <nav class="p3-tabs" aria-label="Filter by status">
        @foreach($tabs as $key => [$label, $count])
            <a class="p3-tab {{ $status === $key ? 'active' : '' }}" @if($status === $key) aria-current="page" @endif
               href="{{ route('queue.index', $key ? ['status' => $key] : []) }}">{{ $label }}<span class="tabular">{{ $count }}</span></a>
        @endforeach
    </nav>

    <div class="p3-list">
        @forelse ($items as $doc)
            <div class="p3-list-row">
                <div class="p3-list-main">
                    <a href="{{ route('documents.edit-content', $doc) }}" class="p3-list-title p3-truncate" title="{{ $doc->display_title }}">{{ $doc->display_title }}</a>
                    <div class="p3-meta">
                        Uploaded {{ $doc->created_at->diffForHumans() }}
                        @if($doc->processing_error) · <span class="text-danger">{{ $doc->processing_error }}</span>@endif
                    </div>
                </div>
                <div class="p3-list-actions">
                    @if ($doc->processing_status !== 'failed')
                        <span class="p3-badge status-{{ $doc->processing_status }}">{{ ucfirst($doc->processing_status) }}</span>
                    @elseif (str_contains((string) $doc->processing_error, 'Unsupported file type'))
                        <a href="{{ route('documents.edit', $doc) }}" class="btn btn-sm btn-outline-secondary">Replace file</a>
                    @else
                        <form method="POST" action="{{ route('documents.retry', $doc) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Retry</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p3-list-empty">Nothing here. Every file in this view has finished processing.</div>
        @endforelse
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
</div>
@endsection
