@extends('layouts.admin')
@section('settings-content')
<div class="d-flex justify-content-between align-items-center mb-3">
<div><h4 class="p3-page-title">Departments</h4><small class="text-muted">Manage the approved PANELCO III units. Departments assigned to users or documents must be reassigned before deletion.</small></div>
<a href="{{ route('admin.departments.create') }}" class="btn btn-success">New department</a>
</div>
<div class="card card-p3 p-0 overflow-hidden">
<table class="table mb-0">
<thead class="table-light"><tr><th>Name</th><th>Description</th><th>Classification keywords</th><th>Users</th><th>Documents</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
<tbody>
@forelse ($departments as $d)
<tr><td class="fw-semibold">{{ $d->name }}</td><td><small class="text-muted">{{ \Illuminate\Support\Str::limit($d->description ?: '—', 80) }}</small></td><td>@php $kw = array_filter(array_map('trim', explode(',', (string) $d->keywords))); @endphp<span class="text-muted" title="{{ implode(', ', $kw) }}">{{ count($kw) ? count($kw).' keywords' : '—' }}</span></td><td class="tabular">{{ $d->users_count }}</td><td class="tabular">{{ $d->documents_count }}</td><td class="text-end"><a href="{{ route('admin.departments.edit', $d) }}" class="btn btn-sm btn-outline-secondary px-3">Edit</a></td></tr>
@empty
<tr><td colspan="6" class="text-center text-muted p-4">No departments yet. Add one with New department.</td></tr>
@endforelse
</tbody>
</table>
</div>
<div class="mt-3">{{ $departments->links() }}</div>
@endsection



