@extends('layouts.admin')
@section('settings-content')
<div class="d-flex justify-content-between align-items-center mb-3">
<h4 class="p3-page-title">Categories</h4>
<a href="{{ route('admin.categories.create') }}" class="btn" style="background:var(--surface);color:var(--brand);border:1px solid var(--brand)">New Category</a>
</div>
<div class="card card-p3 p-0 overflow-hidden">
<table class="table mb-0">
<thead class="table-light"><tr><th>Name</th><th>Keywords</th><th>Documents</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
<tbody>
@forelse ($categories->where('parent_id', null) as $parent)
    <tr><td class="fw-semibold">{{ $parent->name }}</td><td><small class="text-muted" title="{{ $parent->keywords }}">{{ \Illuminate\Support\Str::limit($parent->keywords ?: '—', 80) }}</small></td><td>{{ $parent->documents_count }}</td><td class="text-end"><a href="{{ route('admin.categories.edit', $parent) }}" class="btn btn-sm btn-outline-success">Edit</a></td></tr>
    @foreach ($parent->children as $child)
        <tr><td class="fw-semibold ps-4">↳ {{ $child->name }}</td><td><small class="text-muted" title="{{ $child->keywords }}">{{ \Illuminate\Support\Str::limit($child->keywords ?: '—', 80) }}</small></td><td>{{ $child->documents_count }}</td><td class="text-end"><a href="{{ route('admin.categories.edit', $child) }}" class="btn btn-sm btn-outline-success">Edit</a></td></tr>
    @endforeach
@empty
    <tr><td colspan="4" class="text-center text-muted p-4">No categories yet.</td></tr>
@endforelse
</tbody>
</table>
</div>
<div class="mt-3">{{ $categories->links() }}</div>
@endsection



