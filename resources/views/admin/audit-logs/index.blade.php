@extends('layouts.admin')

@section('settings-content')
@vite('resources/css/pages/admin-audit-logs-index.css')
<div class="mb-3">
    <h4 class="p3-page-title">Audit log</h4>
    <form method="GET" class="d-flex flex-wrap gap-2" role="search">
        <select name="category" class="form-select form-select-sm w-auto" aria-label="Filter by event category">
        <option value="">All activity</option>
        <option value="auth" {{ request('category') === 'auth' ? 'selected' : '' }}>Sign-in &amp; security</option>
        <option value="document" {{ request('category') === 'document' ? 'selected' : '' }}>Document activity</option>
        <option value="user" {{ request('category') === 'user' ? 'selected' : '' }}>User administration</option>
        </select>
        <input name="action" class="form-control form-control-sm" style="max-width:14rem" value="{{ request('action') }}" placeholder="Filter by action…" aria-label="Filter by action">
        <input name="q" class="form-control form-control-sm" style="max-width:18rem" value="{{ request('q') }}" placeholder="Search users or review notes…" aria-label="Search audit users, actions, and review notes">
        <button class="btn btn-sm btn-outline-success">Filter</button>
        </form>
</div>
<div class="card card-p3 p-0 overflow-hidden">
    <table class="table mb-0 align-middle audit-table">
        <thead class="table-light">
            <tr>
                <th scope="col">ID Number</th>
                <th scope="col">Name</th>
                <th scope="col">Action</th>
                <th scope="col">Target</th>
                <th scope="col">Details</th>
                <th scope="col">Time</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
            <tr>
                <td class="text-nowrap"><span class="fw-semibold">{{ $log->user?->employee_id ?? '—' }}</span></td>
                <td>{{ $log->user?->name ?? 'System' }}</td>
                @php $tone = preg_match('/(deleted|purged|declined|rejected|disabled|removed)/', $log->action) ? 'p3-badge-danger' : (preg_match('/(failed|locked|denied)/', $log->action) ? 'p3-badge-warn' : ''); @endphp
                <td><span class="p3-badge {{ $tone }}">{{ \Illuminate\Support\Str::headline($log->action) }}</span></td>
                <td>{{ $log->entity_type ? class_basename($log->entity_type) . ' #' . $log->entity_id : '—' }}</td>
                <td>
        @if($log->metadata['identifier'] ?? false)<div>{{ $log->metadata['identifier'] }}</div>@endif
        @if($log->metadata['ip'] ?? false)<div class="text-muted">{{ $log->metadata['ip'] }}</div>@endif
        @if($log->metadata['user_agent'] ?? false)<small class="text-muted p3-truncate" style="max-width:18rem" title="{{ $log->metadata['user_agent'] }}">{{ \Illuminate\Support\Str::limit($log->metadata['user_agent'], 60) }}</small>@endif
        @if($log->metadata['note'] ?? false)<div class="mt-1">{{ $log->metadata['note'] }}</div>@endif
                </td>
                <td class="text-nowrap" title="{{ $log->created_at }}">{{ $log->created_at->format('d M, H:i') }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center text-muted p-4">No activity matches these filters. Clear a filter to see more.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
