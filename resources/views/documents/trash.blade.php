@extends('layouts.app')

@section('content')
<x-page-header title="Recycle bin" description="Deleted documents stay here, with their versions, until a manager or administrator restores them." />

@error('document')<div class="alert alert-danger">{{ $message }}</div>@enderror

<form method="POST" action="{{ route('documents.restore-many') }}" id="restoreManyForm">
    @csrf
</form>

<div class="d-flex align-items-center gap-2 mb-2">
    <button type="submit" form="restoreManyForm" class="btn btn-sm btn-outline-secondary" id="restoreManyBtn" disabled>
        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Restore selected
    </button>
    <span class="p3-meta" id="restoreManyCount" role="status" aria-live="polite"></span>
</div>

<div class="card card-p3 p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th scope="col" style="width:2.5rem"><input type="checkbox" class="form-check-input" id="restoreAll" aria-label="Select all documents"></th>
                    <th scope="col">Document</th>
                    <th scope="col">Department</th>
                    <th scope="col">Deleted</th>
                    <th scope="col">Uploaded by</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $document)
                    <tr>
                        <td><input type="checkbox" class="form-check-input p3-restore-pick" name="documents[]" value="{{ $document->id }}" form="restoreManyForm" aria-label="Select {{ $document->display_title }}"></td>
                        <td style="max-width:28rem">
                            <div class="fw-semibold p3-truncate" title="{{ $document->display_title }}">{{ $document->display_title }}</div>
                            <div class="p3-meta p3-truncate" title="{{ $document->original_filename }}">{{ $document->original_filename }}</div>
                        </td>
                        <td>{{ $document->department?->name ?? '—' }}</td>
                        <td class="text-nowrap tabular">{{ $document->deleted_at->format('d M Y, H:i') }}</td>
                        <td>{{ $document->uploader?->name ?? 'Former user' }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('documents.restore', $document) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary">Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted p-4">The recycle bin is empty. Deleted documents appear here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $documents->links() }}</div>

<script>
(function () {
    var all = document.getElementById('restoreAll');
    var picks = Array.prototype.slice.call(document.querySelectorAll('.p3-restore-pick'));
    var btn = document.getElementById('restoreManyBtn');
    var count = document.getElementById('restoreManyCount');
    function sync() {
        var n = picks.filter(function (p) { return p.checked; }).length;
        btn.disabled = n === 0;
        count.textContent = n ? n + ' selected' : '';
        if (all) { all.checked = n > 0 && n === picks.length; all.indeterminate = n > 0 && n < picks.length; }
    }
    picks.forEach(function (p) { p.addEventListener('change', sync); });
    if (all) all.addEventListener('change', function () { picks.forEach(function (p) { p.checked = all.checked; }); sync(); });
})();
</script>
@endsection
