@extends('layouts.admin')
@section('settings-content')
<div class="d-flex justify-content-between align-items-center mb-3">
<h4 class="p3-page-title">Categories</h4>
<a href="{{ route('admin.categories.create') }}" class="btn btn-success">New category</a>
</div>
<div class="card card-p3 p-0 overflow-hidden">
<table class="table mb-0">
<thead class="table-light"><tr><th>Name</th><th>Keywords</th><th>Documents</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
<tbody>
@forelse ($categories->where('parent_id', null) as $parent)
    <tr><td class="fw-semibold">{{ $parent->name }}</td><td>@php $kw = array_filter(array_map('trim', explode(',', (string) $parent->keywords))); @endphp<span class="text-muted" title="{{ implode(', ', $kw) }}">{{ count($kw) ? count($kw).' keywords' : '—' }}</span></td><td class="tabular">{{ $parent->documents_count }}</td><td class="text-end"><a href="{{ route('admin.categories.edit', $parent) }}" class="btn btn-sm btn-outline-secondary px-3">Edit</a></td></tr>
    @foreach ($parent->children as $child)
        <tr><td class="ps-4"><span class="text-muted me-1" aria-hidden="true">└</span>{{ $child->name }}</td><td>@php $kw = array_filter(array_map('trim', explode(',', (string) $child->keywords))); @endphp<span class="text-muted" title="{{ implode(', ', $kw) }}">{{ count($kw) ? count($kw).' keywords' : '—' }}</span></td><td class="tabular">{{ $child->documents_count }}</td><td class="text-end"><a href="{{ route('admin.categories.edit', $child) }}" class="btn btn-sm btn-outline-secondary px-3">Edit</a></td></tr>
    @endforeach
@empty
    <tr><td colspan="4" class="text-center text-muted p-4">No categories yet. Add one with New category.</td></tr>
@endforelse
</tbody>
</table>
</div>
<div class="mt-3">{{ $categories->links() }}</div>
@endsection



