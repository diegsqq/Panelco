@extends('layouts.admin')
@section('settings-content')
<div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
    <div>
        <h3 class="p3-page-title">Document expiration review</h3>
        <p class="text-muted mb-0">Review expired documents and documents due to expire within {{ $upcomingDays }} days. This page does not archive or delete documents.</p>
    </div>
</div>

<div class="card card-p3 p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th scope="col">Document</th>
                    <th scope="col">Department</th>
                    <th scope="col">Uploaded by</th>
                    <th scope="col">Expiration</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($documents as $document)
                    @php $isExpired = $document->expiration_date->lte(today()); @endphp
                    <tr>
                        <td class="fw-semibold">{{ $document->title }}</td>
                        <td>{{ $document->department?->name ?? '—' }}</td>
                        <td>{{ $document->uploader?->name ?? 'Unknown' }}</td>
                        <td class="text-nowrap">{{ $document->expiration_date->format('d M Y') }}</td>
                        <td>
                            <span class="badge {{ $isExpired ? 'text-bg-danger' : 'text-bg-warning' }}">
                                {{ $isExpired ? 'Expired' : 'Expires soon' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-success" href="{{ route('documents.edit-content', $document) }}">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted p-4">No documents have expired or expire in the next {{ $upcomingDays }} days.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $documents->links() }}</div>
@endsection



