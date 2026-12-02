@extends('layouts.app')

@section('content')
@vite('resources/css/pages/documents-index.css')

<div class="lib-page" id="libPage">

    {{-- ── Header ── --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <div class="p3-page-title lib-hero-title">Your documents, connected.</div>
            <div class="lib-hero-sub">Find, edit and share the latest knowledge across your organization.</div>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->isManager())
            <a href="{{ route('documents.trash') }}" id="libTrashBtn" class="btn btn-sm" style="border:1px solid var(--brand-line);background:var(--surface);color:var(--ink-3);border-radius:var(--radius-lg);font-weight:600">
                <i class="bi bi-trash3 me-1"></i>Recycle bin
            </a>
            @endif
            <a href="{{ route('documents.upload') }}" class="btn btn-sm" style="background:var(--brand);color:#fff;border:none;border-radius:var(--radius-lg);font-weight:700">
                <i class="bi bi-plus-lg me-1"></i>New document
            </a>
        </div>
    </div>

    {{-- ── Stat bar ── --}}
    @php
        $updatedThisWeek = $documents->getCollection()->filter(fn($d) => $d->updated_at?->gte(now()->startOfWeek()))->count();
        $deptCount = $departments->count();
    @endphp
    <div class="lib-stat-bar">
        <div class="lib-stat-item">
            <div class="lib-stat-ico"><i class="bi bi-files"></i></div>
            <div>
                <div class="lib-stat-val">{{ number_format($documents->total()) }}</div>
                <div class="lib-stat-lbl">Total documents</div>
            </div>
        </div>
        <div class="lib-stat-item">
            <div class="lib-stat-ico"><i class="bi bi-pencil-square"></i></div>
            <div>
                <div class="lib-stat-val">{{ $updatedThisWeek }}</div>
                <div class="lib-stat-lbl">Updated this week</div>
            </div>
        </div>
        <div class="lib-stat-item">
            <div class="lib-stat-ico"><i class="bi bi-diagram-3"></i></div>
            <div>
                <div class="lib-stat-val">{{ $deptCount }}</div>
                <div class="lib-stat-lbl">Departments</div>
            </div>
        </div>
        <div class="lib-stat-item lib-stat-right">
            <div class="lib-stat-ico"><i class="bi bi-chat-text"></i></div>
            <div>
                <div style="font-weight:700;font-size:var(--fs-table);color:var(--ink)">Everything is up to date</div>
                <div class="lib-stat-lbl">Edited versions are saved automatically</div>
            </div>
        </div>
    </div>

    {{-- ── Category cards ── --}}
    <div class="lib-dept-section mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold" style="color:var(--ink);font-size:var(--fs-table)">Folders</span>
            <a href="{{ route('documents.library') }}" class="small fw-semibold text-decoration-none" style="color:var(--ink-3)">View all categories →</a>
        </div>
        <button type="button" class="lib-dept-slider-btn" data-target=".lib-dept-grid" data-dir="-1" aria-label="Scroll folders left" style="left:.35rem"><i class="bi bi-chevron-left"></i></button>
        <div class="lib-dept-grid">
            <a href="{{ route('categories.create') }}" class="lib-dept-card" style="border-style:dashed;border-color:var(--brand-line);background:var(--brand-soft)">
                <div class="lib-dept-ico" style="background:var(--brand-soft);color:var(--brand)"><i class="bi bi-plus-lg"></i></div>
                <div style="min-width:0;flex:1 1 auto">
                    <div class="lib-dept-name" style="color:var(--brand-ink)">New folder</div>
                    <div class="lib-dept-meta">Create a category</div>
                </div>
            </a>
            @if($folders->isNotEmpty())
            @foreach($folders as $cat)
            @php
                $catDocCount = (int) ($catDocCounts->get($cat->id, 0));
            @endphp
            <a href="{{ route('folders.show', $cat) }}"
               class="lib-dept-card {{ (int) request('category_id') === (int) $cat->id ? 'active' : '' }}">
                <div class="lib-dept-ico"><i class="bi bi-folder-fill"></i></div>
                <div style="min-width:0;flex:1 1 auto">
                    <div class="lib-dept-name">{{ $cat->name }}</div>
                    <div class="lib-dept-meta">{{ $catDocCount }} document{{ $catDocCount !== 1 ? 's' : '' }}</div>
                </div>
                <button type="button" class="p-0 border-0 bg-transparent" style="color:var(--ink-3);font-size:var(--fs-meta);line-height:1;flex:0 0 auto" onclick="event.preventDefault()" aria-label="More options"><i class="bi bi-three-dots"></i></button>
            </a>
            @endforeach
            @endif
        </div>
        <button type="button" class="lib-dept-slider-btn" data-target=".lib-dept-grid" data-dir="1" aria-label="Scroll folders right" style="right:.35rem"><i class="bi bi-chevron-right"></i></button>
    </div>

    {{-- ── Table + detail panel ── --}}
    <div class="lib-content-row" id="libContentRow">

        {{-- Left: table card ── --}}
        <div class="lib-table-col" id="libTableCol">

            {{-- Tabs + toolbar (single row) --}}
            <div class="lib-tabs-row">
                <div class="lib-tabs">
                    <button class="lib-tab {{ !request('favorite') && !request('recent') && !request('shared') ? 'active' : '' }}"
                            onclick="location.href='{{ route('documents.library', array_merge(request()->except(['favorite','recent','shared','page']), [])) }}'">
                        <i class="bi bi-files"></i> All documents
                        <span class="lib-tab-count">{{ $documents->total() }}</span>
                    </button>
                    <button class="lib-tab {{ request('recent') ? 'active' : '' }}"
                            onclick="location.href='{{ route('documents.library', array_merge(request()->except(['favorite','recent','shared','page']), ['recent'=>1])) }}'">
                        <i class="bi bi-clock-history"></i> Recently edited
                    </button>
                    <button class="lib-tab {{ request('favorite') ? 'active' : '' }}"
                            onclick="location.href='{{ route('documents.library', array_merge(request()->except(['favorite','recent','shared','page']), ['favorite'=>1])) }}'">
                        <i class="bi bi-star"></i> Starred
                    </button>
                    <button class="lib-tab {{ request('shared') ? 'active' : '' }}"
                            onclick="location.href='{{ route('documents.library', array_merge(request()->except(['favorite','recent','shared','page']), ['shared'=>1])) }}'">
                        <i class="bi bi-people"></i> Shared with me
                    </button>
                </div>

                <div class="lib-toolbar">
                    <form method="GET" action="{{ route('documents.library') }}" class="d-flex flex-nowrap align-items-center gap-2 w-100" role="search" id="libFilterForm">
                        @foreach(request()->except(['q','page']) as $k => $v)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endforeach
                        <div class="input-group input-group-sm" style="width:min(16rem,100%);border-radius:var(--radius);overflow:hidden;border:1px solid var(--brand-line);">
                            <span class="input-group-text" style="background:var(--surface);border:0"><i class="bi bi-search" style="color:var(--brand)"></i></span>
                            <input type="search" name="q" value="{{ $search }}" class="form-control border-0" placeholder="Search by name, topic or keyword..." aria-label="Search documents" style="background:var(--surface)">
                        </div>
                        <select name="department_id" class="form-select form-select-sm" aria-label="Filter by department" style="width:auto;border-color:var(--brand-line);color:var(--brand-ink);font-weight:600" onchange="this.form.submit()">
                            <option value="">Department</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" @selected((string)request('department_id') === (string)$department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                        <select name="category_id" class="form-select form-select-sm" aria-label="Filter by category" style="width:auto;border-color:var(--brand-line);color:var(--brand-ink);font-weight:600" onchange="this.form.submit()">
                            <option value="">Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string)request('category_id') === (string)$category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <div class="d-flex gap-1 ms-auto">
                            @if(collect($validated)->filter(fn($v) => $v !== null && $v !== '' && $v !== 'newest')->isNotEmpty())
                                <a href="{{ route('documents.library') }}" class="btn btn-sm" style="border:1px solid var(--brand-line);color:var(--ink-3);border-radius:var(--radius)">Clear</a>
                            @endif
                            <button type="button" id="libDeleteBtn" class="btn btn-sm" style="border:1px solid var(--brand-line);color:var(--danger);border-radius:var(--radius)" title="Delete selected" disabled>
                                <i class="bi bi-trash3"></i>
                            </button>
                            <a href="{{ route('documents.export', request()->except(['page'])) }}" class="btn btn-sm" style="border:1px solid var(--brand-line);color:var(--ink-3);border-radius:var(--radius)" title="Export CSV">
                                <i class="bi bi-download"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Table --}}
            <div class="lib-table-wrap">
                <table class="table lib-table" id="libTable">
                    <caption class="visually-hidden">Document library results</caption>
                    <thead>
                        <tr>
                            <th scope="col" style="width:30px"><input type="checkbox" class="form-check-input" id="libCheckAll" aria-label="Select all"></th>
                            <th scope="col">Document name <i class="bi bi-arrow-up" style="font-size:var(--fs-meta)"></i></th>
                            <th scope="col">Last modified</th>
                            <th scope="col">Access</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $doc)
                        @php
                            $mime = strtolower((string) $doc->mime_type);
                            $filename = strtolower((string) $doc->original_filename);
                            $isWord = str_ends_with($filename, '.docx') || str_ends_with($filename, '.doc') || str_contains($mime, 'word');
                            $fileType = str_contains($mime, 'pdf') || str_ends_with($filename, '.pdf') ? ['PDF', 'bi-file-earmark-pdf-fill', 'var(--danger)']
                                      : ($isWord ? ['Word', 'bi-file-earmark-word-fill', '#2b579a']
                                      : (str_starts_with($mime, 'image/') ? ['Image','bi-file-earmark-image-fill','var(--brand)']
                                      : (str_contains($mime, 'text') || str_ends_with($filename, '.txt') ? ['Text',  'bi-file-earmark-text-fill','var(--ink-3)']
                                      : ['File', 'bi-file-earmark-fill', 'var(--ink-3)'])));
                            $uploaderInitials = $doc->uploader?->initials() ?? '?';
                            $uploaderColor = 'var(--brand)';
                            $accessLevel = $doc->access_level ?? 'private';
                            $accessLabels = [
                                'private' => 'Only you',
                                'link' => 'Anyone with link',
                                'all_employees' => 'All employees',
                            ];
                        @endphp
                        <tr class="lib-doc-row" data-id="{{ $doc->id }}"
                            data-title="{{ $doc->display_title }}"
                            data-sub="{{ $doc->category?->name ?? $doc->suggestedCategory?->name ?? 'Uncategorized' }} / {{ $doc->department?->name ?? $doc->suggestedDepartment?->name ?? '—' }}"
                            data-modified="{{ $doc->updated_at?->format('M d, Y') ?? '—' }}"
                            data-status="{{ ucfirst($doc->processing_status ?? 'pending') }}"
                            data-version="v{{ $doc->version_number ?? '1' }}"
                            data-dept="{{ $doc->department?->name ?? $doc->suggestedDepartment?->name ?? '—' }}"
                            data-cat="{{ $doc->category?->name ?? $doc->suggestedCategory?->name ?? 'Uncategorized' }}"
                            data-uploader="{{ $doc->uploader?->name ?? 'Unknown' }}"
                            data-filetype="{{ $fileType[0] }}"
                            data-size="{{ $doc->file_size >= 1048576 ? number_format($doc->file_size/1048576,1).' MB' : number_format($doc->file_size/1024,0).' KB' }}"
                            data-url="{{ route('documents.preview', $doc) }}"
                            data-icon="{{ $fileType[1] }}"
                            data-iconcolor="{{ $fileType[2] }}"
                            data-initials="{{ $uploaderInitials }}"
                            data-access-level="{{ $accessLevel }}"
                            data-shared-users="{{ $doc->authorizedUsers->pluck('id')->implode(',') }}">
                            <td><input type="checkbox" class="form-check-input lib-row-check" aria-label="Select {{ $doc->display_title }}"></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="lib-file-icon {{ $fileType[1] }}" style="color:{{ $fileType[2] }};flex:0 0 auto" aria-hidden="true"></i>
                                    <div style="min-width:0">
                                        <a href="{{ route('documents.preview', $doc) }}" class="lib-doc-name text-decoration-none d-block text-truncate" title="{{ $doc->display_title }}">
                                            {{ $doc->display_title }}
                                        </a>
                                        <div style="font-size:var(--fs-meta);color:var(--ink-3)">
                                            {{ $doc->category?->name ?? $doc->suggestedCategory?->name ?? 'Uncategorized' }} / {{ $doc->department?->name ?? $doc->suggestedDepartment?->name ?? '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <div style="font-size:var(--fs-meta);color:var(--ink-3)">{{ $doc->updated_at?->format('M d, Y') ?? '—' }}</div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="lib-avatar" title="{{ $doc->uploader?->name ?? 'Unknown' }}" style="background:{{ $uploaderColor }}20;color:{{ $uploaderColor }}">{{ $uploaderInitials }}</span>
                                    <span class="lib-ver">v{{ $doc->version_number ?? '1' }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1" style="font-size:var(--fs-meta);color:var(--ink-3)">
                                    <i class="bi bi-people-fill" style="color:var(--brand)"></i>
                                    {{ $accessLabels[$accessLevel] ?? 'Only you' }}
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm p-1" style="background:none;border:none;color:var(--ink-3)" title="Actions for {{ $doc->display_title }}" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" style="border-radius:var(--radius-lg);border-color:var(--brand-line)">
                                        <li><a class="dropdown-item" href="{{ route('documents.preview', $doc) }}"><i class="bi bi-eye me-2" style="color:var(--brand)"></i>View</a></li>
                                        @can('update', $doc)
                                        @if($isWord)
                                        <li><a class="dropdown-item" href="{{ route('documents.edit-content', $doc) }}"><i class="bi bi-pencil-square me-2" style="color:var(--brand)"></i>Open in editor</a></li>
                                        @endif
                                        <li><a class="dropdown-item" href="{{ route('documents.edit', $doc) }}"><i class="bi bi-pencil me-2" style="color:var(--brand)"></i>Edit details</a></li>
                                        @endcan
                                        @can('delete', $doc)
                                        <li><hr class="dropdown-divider"></li>
                                        <li><button type="button" class="dropdown-item text-danger" data-delete-url="{{ route('documents.destroy', $doc) }}" onclick="window.__libDeleteUrl=this.getAttribute('data-delete-url');bootstrap.Modal.getOrCreateInstance(document.getElementById('libDeleteModal')).show()"><i class="bi bi-trash me-2"></i>Delete</button></li>
                                        @endcan
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-folder2-open fs-2" style="color:var(--ink-3)"></i>
                                <p class="fw-semibold mt-2 mb-2" style="color:var(--ink-3)">No documents found.</p>
                                <a href="{{ route('documents.upload') }}" class="btn btn-sm" style="background:var(--brand);color:#fff;border-radius:var(--radius-lg)">Upload a document</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="lib-pagination" role="navigation" aria-label="Document result pages">
                <span class="lib-pagination-info">
                    Showing {{ $documents->firstItem() }}&ndash;{{ $documents->lastItem() }} of {{ number_format($documents->total()) }} documents
                </span>
                <div class="d-flex align-items-center gap-1">
                    @if($documents->onFirstPage())
                        <span class="lib-pg-btn disabled"><i class="bi bi-chevron-left"></i></span>
                    @else
                        <a class="lib-pg-btn" href="{{ $documents->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                    @endif
                    @foreach(range(max(1,$documents->currentPage()-1), min($documents->lastPage(),$documents->currentPage()+1)) as $pg)
                        @if($pg === $documents->currentPage())
                            <span class="lib-pg-btn" style="background:var(--brand);color:#fff;border-color:var(--brand);font-weight:700" aria-label="Page {{ $pg }} of {{ $documents->lastPage() }}" aria-current="page">{{ $pg }}</span>
                        @else
                            <a class="lib-pg-btn" href="{{ $documents->url($pg) }}">{{ $pg }}</a>
                        @endif
                    @endforeach
                    @if($documents->currentPage() < $documents->lastPage() - 1)
                        <span class="lib-pg-btn disabled" style="border:0;background:none;color:var(--ink-3)">…</span>
                        <a class="lib-pg-btn" href="{{ $documents->url($documents->lastPage()) }}">{{ $documents->lastPage() }}</a>
                    @endif
                    @if($documents->hasMorePages())
                        <a class="lib-pg-btn" href="{{ $documents->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                    @else
                        <span class="lib-pg-btn disabled"><i class="bi bi-chevron-right"></i></span>
                    @endif
                </div>
            </div>

        </div>{{-- /lib-table-col --}}

        {{-- Right: detail side panel ── --}}
        <div class="lib-detail" id="libDetail">
            <div class="lib-detail-head">
                <span class="lib-detail-title">Document details</span>
                <button class="lib-detail-close" id="libDetailClose" aria-label="Close detail panel"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="lib-detail-body" id="libDetailBody">
                <div class="d-flex align-items-center gap-2">
                    <div class="lib-detail-ico" id="libDetailIco"><i class="bi bi-file-earmark-text" id="libDetailIcoIcon"></i></div>
                </div>
                <div>
                    <div class="lib-detail-doc-title" id="libDetailDocTitle">—</div>
                    <div class="lib-detail-doc-sub" id="libDetailDocSub">—</div>
                </div>
                <a href="#" class="lib-detail-open-btn" id="libDetailOpenBtn">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Open preview
                </a>
                <hr class="lib-detail-divider">
                <div class="lib-detail-meta">
                    <div class="lib-detail-row"><span class="lib-detail-key">Department</span><span class="lib-detail-val" id="libDetailDept">—</span></div>
                    <div class="lib-detail-row"><span class="lib-detail-key">Category</span><span class="lib-detail-val" id="libDetailCat">—</span></div>
                    <div class="lib-detail-row"><span class="lib-detail-key">Owner</span><span class="lib-detail-val" id="libDetailOwner">—</span></div>
                    <div class="lib-detail-row"><span class="lib-detail-key">Updated</span><span class="lib-detail-val" id="libDetailUpdated">—</span></div>
                    <div class="lib-detail-row"><span class="lib-detail-key">Size</span><span class="lib-detail-val" id="libDetailSize">—</span></div>
                    <div class="lib-detail-row"><span class="lib-detail-key">Version</span><span class="lib-detail-val" id="libDetailVersion">—</span></div>
                </div>
                <hr class="lib-detail-divider">
                <div>
                    <div class="lib-detail-section-title mb-2">Access</div>
                    <a href="#" class="lib-detail-chip clickable" data-bs-toggle="modal" data-bs-target="#shareAccessModal" style="color:var(--brand);text-decoration:none"><i class="bi bi-people-fill" style="color:var(--brand)"></i> <span id="libDetailAccessLabel">All employees can view</span></a>
                </div>
            </div>
        </div>

    {{-- Share access modal --}}
    <div class="modal fade" id="shareAccessModal" tabindex="-1" aria-labelledby="shareAccessModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:480px">
            <div class="modal-content p3-modal">
                <form method="POST" action="#" id="libShareAccessForm">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" id="shareAccessModalLabel"><i class="bi bi-share me-2" style="color:var(--brand)"></i>Share access</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body pt-2">
                        <p class="small text-muted mb-3">Choose who can open this document.</p>
                        <div class="d-grid gap-2 mb-3">
                            <label class="up-access-option"><input type="radio" name="access_level" value="private"> <span><span class="fw-semibold d-block">Only you</span><span class="small">Only you can open this document.</span></span></label>
                            <label class="up-access-option"><input type="radio" name="access_level" value="link"> <span><span class="fw-semibold d-block">Anyone with link</span><span class="small">Anyone signed in with the link can open it.</span></span></label>
                            <label class="up-access-option"><input type="radio" name="access_level" value="all_employees"> <span><span class="fw-semibold d-block">All employees</span><span class="small">Every employee can open it.</span></span></label>
                        </div>

                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-p3" id="libApplyShareAccess">Apply sharing</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    </div>{{-- /lib-content-row --}}



</div>{{-- /lib-page --}}

{{-- Delete modal --}}
<div class="modal fade" id="libDeleteModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;width:calc(100% - 2rem)">
        <div class="modal-content p3-modal">
            <div class="text-center pt-4 px-4">
                <div class="p3-meow"><img src="{{ asset('images/meow.gif') }}" alt="meow" style="width:90px;height:90px;object-fit:contain"></div>
                <h5 class="fw-bold mt-3 mb-0">Delete this document?</h5>
                <p class="text-muted mb-0 mt-2" style="font-size:var(--fs-body)">This permanently removes the file and its indexed passages. This action cannot be undone.</p>
            </div>
            <div class="p3-modal-actions">
                <button type="button" class="btn btn-outline-secondary px-4 flex-fill" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-outline-danger px-4 flex-fill" id="libConfirmDeleteBtn"><i class="bi bi-trash me-1"></i>Delete</button>
            </div>
        </div>
    </div>
</div>
<form id="libDeleteForm" method="POST" style="display:none">@csrf @method('DELETE')</form>

<script>
(function () {
    /* ── Delete modal ── */
    var form = document.getElementById('libDeleteForm');
    var btn  = document.getElementById('libConfirmDeleteBtn');
    var pendingUrl = null;
    var modal = document.getElementById('libDeleteModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (e) {
            var t = e.relatedTarget;
            if (t && t.getAttribute('data-delete-url')) pendingUrl = t.getAttribute('data-delete-url');
            if (!pendingUrl && window.__libDeleteUrl) pendingUrl = window.__libDeleteUrl;
        });
    }
    document.addEventListener('click', function (e) {
        var t = e.target && e.target.closest ? e.target.closest('[data-delete-url]') : null;
        if (t) { window.__libDeleteUrl = t.getAttribute('data-delete-url'); pendingUrl = window.__libDeleteUrl; }
    }, true);
    if (btn) {
        btn.addEventListener('click', function () {
            var url = pendingUrl || window.__libDeleteUrl;
            if (url && form) { form.action = url; form.submit(); }
        });
    }

    /* ── Detail panel ── */
    var detail = document.getElementById('libDetail');
    var closeBtn = document.getElementById('libDetailClose');
    var tableCol = document.getElementById('libTableCol');
    var currentRow = null;
    var accessLabels = { private: 'Only you', link: 'Anyone with link', all_employees: 'All employees' };

    function openDetail(row) {
        if (currentRow) currentRow.classList.remove('selected');
        currentRow = row;
        row.classList.add('selected');

        var d = row.dataset;
        document.getElementById('libDetailDocTitle').textContent  = d.title    || '—';
        document.getElementById('libDetailDocSub').textContent    = d.sub      || '—';
        document.getElementById('libDetailDept').textContent      = d.dept     || '—';
        document.getElementById('libDetailCat').textContent       = d.cat      || '—';
        document.getElementById('libDetailOwner').textContent     = d.uploader || '—';
        document.getElementById('libDetailUpdated').textContent   = d.modified || '—';
        document.getElementById('libDetailSize').textContent      = d.size     || '—';
        document.getElementById('libDetailVersion').textContent   = d.version  || '—';
        document.getElementById('libDetailOpenBtn').href          = d.url      || '#';

        var accessChipLabel = document.getElementById('libDetailAccessLabel');
        if (accessChipLabel) {
            var accessLevel = d.accessLevel || 'private';
            accessChipLabel.textContent = (accessLabels[accessLevel] || accessLevel) + ' can view';
        }

        var icoEl = document.getElementById('libDetailIcoIcon');
        if (icoEl) { icoEl.className = 'bi ' + (d.icon || 'bi-file-earmark-text'); icoEl.style.color = d.iconcolor || 'var(--brand)'; }

        detail.classList.add('open');
    }

    function closeDetail() {
        detail.classList.remove('open');
        if (currentRow) { currentRow.classList.remove('selected'); currentRow = null; }
    }

    if (closeBtn) closeBtn.addEventListener('click', closeDetail);

    document.querySelectorAll('.lib-doc-row').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a') || e.target.closest('.dropdown') || e.target.closest('.form-check-input')) return;
            if (detail.classList.contains('open') && currentRow === row) { closeDetail(); return; }
            openDetail(row);
        });
    });

    /* ── Share access modal population ── */
    var shareAccessModal = document.getElementById('shareAccessModal');
    var shareAccessForm = document.getElementById('libShareAccessForm');
    var sharedUserSelect = document.getElementById('libSharedUserIds');
    if (shareAccessModal) {
        shareAccessModal.addEventListener('show.bs.modal', function () {
            if (!currentRow) return;
            var d = currentRow.dataset;
            var accessLevel = d.accessLevel || 'private';
            var shared = (d.sharedUsers || '').split(',').filter(Boolean);
            if (shareAccessForm) shareAccessForm.action = '/library/' + (d.id || '') + '/share';
            shareAccessModal.querySelectorAll('input[name="access_level"]').forEach(function (radio) {
                radio.checked = radio.value === accessLevel;
            });
            if (sharedUserSelect) {
                Array.from(sharedUserSelect.options).forEach(function (option) {
                    option.selected = shared.indexOf(option.value) !== -1;
                });
            }
        });
    }

    /* ── Select all checkbox ── */
    var checkAll = document.getElementById('libCheckAll');
    var deleteBtn = document.getElementById('libDeleteBtn');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.lib-row-check').forEach(function (c) { c.checked = checkAll.checked; });
            updateDeleteButton();
        });
    }

    /* ── Enable delete button when rows are selected ── */
    function updateDeleteButton() {
        var checked = document.querySelectorAll('.lib-row-check:checked');
        if (deleteBtn) {
            deleteBtn.disabled = checked.length === 0;
        }
    }

    document.querySelectorAll('.lib-row-check').forEach(function (checkbox) {
        checkbox.addEventListener('change', updateDeleteButton);
    });

    /* ── Delete selected documents ── */
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            var checked = Array.from(document.querySelectorAll('.lib-row-check:checked'));
            if (checked.length === 0) return;

            var docIds = checked.map(function (cb) {
                return cb.closest('tr').getAttribute('data-id');
            }).filter(Boolean);

            if (docIds.length === 0) return;

            var plural = docIds.length > 1;
            if (!confirm('Delete ' + docIds.length + ' document' + (plural ? 's' : '') + '? This will move ' + (plural ? 'them' : 'it') + ' to the recycle bin.')) {
                return;
            }

            // Create a form and submit for each document
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("documents.bulkDelete") }}';
            form.style.display = 'none';

            var csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = '{{ csrf_token() }}';
            form.appendChild(csrfInput);

            var methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';
            form.appendChild(methodInput);

            docIds.forEach(function (id) {
                var idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'document_ids[]';
                idInput.value = id;
                form.appendChild(idInput);
            });

            document.body.appendChild(form);
            form.submit();
        });
    }

    /* ── Folder strip: one row, arrows scroll ── */
    var folderStrip = document.querySelector('.lib-dept-grid');
    var folderBtns = document.querySelectorAll('.lib-dept-slider-btn');
    function updateFolderButtons() {
        if (!folderStrip) return;
        var atStart = folderStrip.scrollLeft <= 1;
        var atEnd = folderStrip.scrollLeft + folderStrip.clientWidth >= folderStrip.scrollWidth - 4;
        folderBtns.forEach(function (btn) {
            btn.disabled = btn.getAttribute('data-dir') === '-1' ? atStart : atEnd;
        });
    }
    folderBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!folderStrip) return;
            var dir = parseInt(btn.getAttribute('data-dir'), 10);
            folderStrip.scrollBy({ left: dir * folderStrip.clientWidth * .8, behavior: 'smooth' });
        });
    });
    if (folderStrip) {
        folderStrip.addEventListener('scroll', updateFolderButtons, { passive: true });
        window.addEventListener('resize', updateFolderButtons);
        updateFolderButtons();
    }
})();
</script>
@endsection



