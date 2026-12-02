@extends('layouts.app')

@section('content')
<style>
    body:has(#libPage) main { padding: .75rem 1rem .5rem !important; }
    /* Full-fit: Document Library page never scrolls — only the table card scrolls inside. */
    body:has(#libPage) main { flex: 1 1 auto; min-height: 0; overflow: hidden; display: flex; flex-direction: column; }

    /* ── Page shell ── */
    .lib-page { display: flex; flex-direction: column; gap: .75rem; flex: 1 1 auto; min-height: 0; }
    .lib-page > *:not(#libContentRow) { flex: 0 0 auto; }

    /* ── Header ── */
    .lib-hero-title { font-size: 1.55rem; font-weight: 800; color: var(--brand-ink); line-height: 1.2; }
    .lib-hero-sub   { color: var(--ink-3); font-size: .85rem; margin-top: .2rem; }
    [data-theme="dark"] .lib-hero-title { color: var(--brand-ink); }
    [data-theme="dark"] .lib-hero-sub   { color: var(--ink-3); }

    /* ── Stat bar ── */
    .lib-stat-bar { display: flex; align-items: center; gap: 0; background: #fff; border: 1px solid var(--line-soft); border-radius: 1rem; overflow: hidden; flex-wrap: wrap; }
    [data-theme="dark"] .lib-stat-bar { background: var(--surface); border-color: var(--line); }
    .lib-stat-item { display: flex; align-items: center; gap: .7rem; padding: 1rem 1.5rem; border-right: 1px solid var(--line-soft); flex: 1 1 0; min-width: 0; }
    .lib-stat-item:last-child { border-right: 0; }
    [data-theme="dark"] .lib-stat-item { border-color: var(--line); }
    .lib-stat-ico  { width: 38px; height: 38px; border-radius: .6rem; background: #f4f4f6; display: flex; align-items: center; justify-content: center; color: var(--ink-3); font-size: 1.05rem; flex: 0 0 38px; }
    .lib-stat-val  { font-weight: 800; font-size: 1.3rem; color: var(--ink); line-height: 1.1; }
    .lib-stat-lbl  { font-size: .72rem; color: var(--ink-3); margin-top: .1rem; }
    .lib-stat-right { flex: 1.4 1 0; border-right: 0; justify-content: flex-start; gap: .5rem; }
    .lib-stat-right .lib-stat-ico { background: #f4f4f6; color: var(--ink-3); }
    [data-theme="dark"] .lib-stat-ico  { background: var(--surface-2); color: var(--ink-3); }
    [data-theme="dark"] .lib-stat-val  { color: #fff; }
    [data-theme="dark"] .lib-stat-lbl  { color: var(--ink-3); }

    /* ── Department cards ── */
    .lib-dept-section { position: relative; background: #fff; border: 1px solid var(--line-soft); border-radius: 1rem; padding: 1rem 1.25rem 1.1rem; }
    [data-theme="dark"] .lib-dept-section { background: var(--surface); border-color: var(--line); }
    .lib-dept-grid { display: grid; grid-template-rows: auto; grid-auto-flow: column; grid-auto-columns: minmax(190px, 1fr); gap: .75rem; overflow-x: auto; overflow-y: hidden; scroll-snap-type: x proximity; scroll-padding-inline: 2rem; padding: .1rem 2rem .25rem; scrollbar-width: none; }
    .lib-dept-grid::-webkit-scrollbar { display: none; }
    @media (max-width: 991.98px) { .lib-dept-grid { grid-auto-columns: minmax(170px, 1fr); } }
    @media (max-width: 575.98px)  { .lib-dept-grid { grid-auto-columns: minmax(150px, 1fr); } }
    .lib-dept-slider-btn { position: absolute; top: 64%; transform: translateY(-50%); z-index: 5; width: 30px; height: 30px; border-radius: 50%; border: 1px solid var(--brand-line); background: #fff; color: var(--brand-ink); display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; cursor: pointer; box-shadow: 0 2px 8px rgba(10,31,92,.10); transition: all .15s ease; }
    .lib-dept-slider-btn:hover:not(:disabled) { background: var(--brand-soft); border-color: var(--brand); }
    .lib-dept-slider-btn:disabled { opacity: .35; cursor: not-allowed; }
    [data-theme="dark"] .lib-dept-slider-btn { background: var(--surface-2); border-color: var(--brand-ink); color: var(--brand-ink); box-shadow: none; }
    .lib-dept-card { scroll-snap-align: start; background: #fff; border: 1px solid var(--line-soft); border-radius: .85rem; padding: .4rem .6rem; display: flex; flex-direction: row; align-items: center; gap: .6rem; cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease; text-decoration: none; }
    .lib-dept-card:hover { border-color: #c5c5db; box-shadow: 0 4px 14px rgba(0,0,0,.07); }
    .lib-dept-card.active { border-color: var(--brand); background: var(--brand-soft); }
    [data-theme="dark"] .lib-dept-card { background: #1a2620; border-color: var(--line); }
    [data-theme="dark"] .lib-dept-card:hover { border-color: var(--brand-line); box-shadow: none; }
    [data-theme="dark"] .lib-dept-card.active { background: var(--brand-soft); border-color: var(--brand); }
    .lib-dept-ico  { width: 26px; height: 26px; border-radius: .45rem; background: #f4f4f6; display: flex; align-items: center; justify-content: center; color: var(--ink-3); font-size: .8rem; }
    [data-theme="dark"] .lib-dept-ico { background: var(--surface-2); color: var(--ink-3); }
    .lib-dept-card.active .lib-dept-ico { background: var(--brand-soft); color: var(--brand); }
    .lib-dept-name { font-weight: 700; font-size: .78rem; color: var(--ink); margin-top: .05rem; }
    .lib-dept-meta { font-size: .64rem; color: var(--ink-3); }
    [data-theme="dark"] .lib-dept-name { color: var(--ink); }
    [data-theme="dark"] .lib-dept-meta { color: var(--ink-3); }

    /* ── Main content area (table + optional detail panel) ── */
    .lib-content-row { display: flex; gap: .85rem; flex: 1 1 auto; min-height: 0; }
    .lib-table-col   { flex: 1 1 auto; min-width: 0; min-height: 0; display: flex; flex-direction: column; background: #fff; border: 1px solid var(--brand-line); border-radius: 1rem; overflow: hidden; }
    [data-theme="dark"] .lib-table-col { background: var(--surface); border-color: var(--line); }

    /* ── Tabs + toolbar row ── */
    .lib-tabs-row { display: flex; align-items: center; justify-content: space-between; gap: .6rem; flex-wrap: nowrap; padding: .5rem 1rem; border-bottom: 1px solid var(--brand-soft); flex: 0 0 auto; }
    [data-theme="dark"] .lib-tabs-row { border-color: var(--line); }
    .lib-tabs { display: flex; gap: .25rem; padding: 0; border: 0; flex-wrap: wrap; flex: 0 0 auto; }
    .lib-toolbar { display: flex; flex-wrap: nowrap; align-items: center; gap: .6rem; padding: 0; border: 0; background: transparent; flex: 0 0 auto; }
    .lib-tab  { padding: .38rem .9rem; border-radius: .55rem; font-size: .82rem; font-weight: 600; color: var(--ink-3); background: transparent; border: none; cursor: pointer; transition: all .15s ease; display: flex; align-items: center; gap: .35rem; }
    .lib-tab.active { background: var(--brand-soft); color: var(--brand-ink); }
    .lib-tab:hover:not(.active) { background: var(--brand-soft); color: var(--brand); }
    [data-theme="dark"] .lib-tab       { color: var(--ink-3); }
    [data-theme="dark"] .lib-tab.active { background: var(--surface-2); color: var(--brand-ink); }
    .lib-tab-count { font-size: .7rem; background: var(--brand-line); color: var(--brand-ink); border-radius: 2rem; padding: .05rem .45rem; font-weight: 700; }
    [data-theme="dark"] .lib-tab-count { background: var(--surface-2); color: var(--brand-ink); }

    /* ── Toolbar (search/filters) ── */
    /* (toolbar styling moved above) */
    [data-theme="dark"] .lib-toolbar { background: var(--surface); border-color: var(--line); }
    /* Dark mode — search bar + recycle bin (inline white styles overridden) */
    [data-theme="dark"] #libTrashBtn { background: var(--surface-2) !important; border-color: var(--line) !important; color: var(--ink-2) !important; }
    [data-theme="dark"] #libTrashBtn:hover { background: var(--surface-2) !important; color: #fff !important; }
    [data-theme="dark"] #libDeleteBtn { background: var(--surface-2) !important; border-color: var(--line) !important; color: #ff6b6b !important; }
    [data-theme="dark"] #libDeleteBtn:hover:not(:disabled) { background: #2a1f1f !important; color: #ff8787 !important; }
    [data-theme="dark"] #libDeleteBtn:disabled { opacity: 0.4; }
    [data-theme="dark"] #libFilterForm .input-group { border-color: var(--line) !important; }
    [data-theme="dark"] #libFilterForm .input-group-text { background: var(--surface-2) !important; color: var(--ink-2) !important; }
    [data-theme="dark"] #libFilterForm .form-control { background: var(--surface-2) !important; color: var(--ink) !important; }
    [data-theme="dark"] #libFilterForm .form-control::placeholder { color: var(--ink-3) !important; }
    [data-theme="dark"] #libFilterForm .form-control:focus { background: var(--surface-2) !important; color: #fff !important; }

    /* ── Table ── */
    .lib-table-wrap { overflow: auto; flex: 1 1 auto; min-height: 0; }
    .lib-table { width: 100%; margin: 0; font-size: .8rem; }
    .lib-table > :not(caption) > * > * { padding: .55rem .75rem; border-color: var(--brand-soft); vertical-align: middle; }
    .lib-table thead th { background: var(--brand-soft); color: var(--ink-3); font-weight: 600; font-size: .7rem; letter-spacing: .4px; white-space: nowrap; border-bottom: 1px solid var(--brand-line) !important; }
    .lib-table tbody tr { border-color: var(--brand-soft); transition: background-color .1s ease; cursor: pointer; }
    .lib-table tbody tr:hover { background: var(--brand-soft); }
    .lib-table tbody tr.selected { background: var(--brand-soft); }
    [data-theme="dark"] .lib-table { --bs-table-bg: transparent; --bs-table-color: var(--brand-line); --bs-table-border-color: var(--line); }
    [data-theme="dark"] .lib-table thead th { background: var(--surface); color: var(--ink-3); border-color: var(--line) !important; }
    [data-theme="dark"] .lib-table tbody tr:hover { background: var(--surface-2); }
    [data-theme="dark"] .lib-table tbody tr.selected { background: var(--brand-soft); }
    .lib-doc-name { max-width: 220px; color: var(--brand-ink); font-weight: 600; }
    [data-theme="dark"] .lib-doc-name { color: var(--brand-ink); }
    .lib-file-icon { font-size: 1.05rem; }
    .lib-avatar { width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 22px; border-radius: 50%; background: var(--brand-soft); color: var(--brand-ink); font-size: .58rem; font-weight: 700; }
    [data-theme="dark"] .lib-avatar { background: var(--surface-2); color: var(--brand-ink); }
    .lib-ver { font-size: .68rem; color: var(--ink-3); background: var(--brand-soft); border-radius: .3rem; padding: .08rem .35rem; }
    [data-theme="dark"] .lib-ver { background: var(--surface-2); color: var(--ink-3); }

    /* ── Pagination ── */
    .lib-pagination { padding: .6rem 1rem; border-top: 1px solid var(--brand-soft); display: flex; align-items: center; justify-content: space-between; gap: .5rem; flex-wrap: wrap; flex: 0 0 auto; }
    [data-theme="dark"] .lib-pagination { border-color: var(--line); }
    .lib-pagination-info { font-size: .78rem; color: var(--ink-3); }
    .lib-pg-btn { width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: .45rem; border: 1px solid var(--brand-line); background: #fff; color: var(--brand-ink); font-size: .75rem; text-decoration: none; transition: all .15s ease; }
    .lib-pg-btn:hover { background: var(--brand-soft); border-color: var(--brand); }
    .lib-pg-btn.disabled { opacity: .4; pointer-events: none; color: #aaa; }
    [data-theme="dark"] .lib-pg-btn { background: var(--surface); border-color: var(--line); color: var(--brand-ink); }

    /* ── Detail side panel ── */
    .lib-detail { width: 280px; flex: 0 0 280px; background: #fff; border: 1px solid var(--brand-line); border-radius: 1rem; overflow: hidden; display: none; flex-direction: column; }
    .lib-detail.open { display: flex; }
    [data-theme="dark"] .lib-detail { background: var(--surface); border-color: var(--line); }
    .lib-detail-head { display: flex; align-items: center; justify-content: space-between; padding: .5rem .75rem; border-bottom: 1px solid var(--brand-soft); flex: 0 0 auto; }
    [data-theme="dark"] .lib-detail-head { border-color: var(--line); }
    .lib-detail-title { font-weight: 700; font-size: .82rem; color: var(--brand-ink); }
    [data-theme="dark"] .lib-detail-title { color: var(--brand-ink); }
    .lib-detail-close { background: none; border: none; color: var(--ink-3); font-size: .9rem; cursor: pointer; padding: 0; line-height: 1; }
    .lib-detail-body  { flex: 1 1 auto; overflow: hidden; padding: .65rem .75rem; display: flex; flex-direction: column; gap: .4rem; min-height: 0; }
    .lib-detail-body .gap-2 { gap: .35rem !important; }
    .lib-detail-ico   { width: 34px; height: 34px; border-radius: .55rem; background: var(--brand-soft); display: flex; align-items: center; justify-content: center; color: var(--brand); font-size: 1rem; flex: 0 0 34px; }
    [data-theme="dark"] .lib-detail-ico { background: var(--surface-2); }
    .lib-detail-doc-title { font-weight: 700; font-size: .85rem; color: var(--brand-ink); line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; max-height: 3.75em; }
    [data-theme="dark"] .lib-detail-doc-title { color: var(--brand-ink); }
    .lib-detail-doc-sub   { font-size: .7rem; color: var(--ink-3); margin-top: .1rem; }
    .lib-detail-open-btn  { display: block; text-align: center; background: var(--brand); color: #fff; border-radius: .55rem; padding: .4rem .75rem; font-weight: 700; font-size: .76rem; text-decoration: none; transition: background-color .15s ease; }
    .lib-detail-open-btn:hover { background: var(--brand-ink); color: #fff; }
    .lib-detail-meta { display: flex; flex-direction: column; gap: .22rem; }
    .lib-detail-row  { display: flex; justify-content: space-between; align-items: flex-start; gap: .5rem; font-size: .72rem; line-height: 1.3; }
    .lib-detail-key  { color: var(--ink-3); flex: 0 0 auto; }
    .lib-detail-val  { color: var(--brand-ink); font-weight: 600; text-align: right; }
    [data-theme="dark"] .lib-detail-val { color: var(--brand-ink); }
    .lib-detail-divider { border: 0; border-top: 1px solid var(--brand-soft); margin: .15rem 0; }
    [data-theme="dark"] .lib-detail-divider { border-color: var(--line); }
    .lib-detail-section-title { font-weight: 700; font-size: .72rem; color: var(--ink-3); letter-spacing: .4px; margin-bottom: .3rem !important; }
    .lib-detail-chip { display: inline-flex; align-items: center; gap: .3rem; font-size: .7rem; color: var(--ink-3); background: var(--brand-soft); border-radius: 2rem; padding: .18rem .55rem; }
    .lib-detail-chip.clickable { cursor: pointer; color: var(--brand); background: transparent; border: 1px solid var(--brand-line); }
    .lib-detail-chip.clickable:hover { background: var(--brand-soft); border-color: var(--brand); }
    [data-theme="dark"] .lib-detail-chip { background: var(--surface-2); color: var(--ink-3); }
    [data-theme="dark"] .lib-detail-chip.clickable { background: transparent; color: var(--brand-ink); border-color: var(--brand-ink); }
    [data-theme="dark"] .lib-detail-chip.clickable:hover { background: var(--surface-2); border-color: var(--brand); color: #fff; }

    @media (max-width: 767.98px) {
        body:has(#libPage) main { padding: .5rem !important; display: block; overflow: visible; height: auto; flex: none; }
        .lib-page, .lib-content-row { flex: none; }
        .lib-table-col, .lib-table-wrap { flex: none; min-height: 0; }
        .lib-table-wrap { overflow-x: auto; overflow-y: visible; }
        .lib-detail { width: 100%; flex: 0 0 auto; }
        .lib-content-row { flex-direction: column; }
    }
</style>

<div class="lib-page" id="libPage">

    {{-- ── Header ── --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <div class="lib-hero-title">Your documents, connected.</div>
            <div class="lib-hero-sub">Find, edit and share the latest knowledge across your organization.</div>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->isManager())
            <a href="{{ route('documents.trash') }}" id="libTrashBtn" class="btn btn-sm" style="border:1px solid var(--brand-line);background:#fff;color:var(--ink-3);border-radius:.65rem;font-weight:600">
                <i class="bi bi-trash3 me-1"></i>Recycle bin
            </a>
            @endif
            <a href="{{ route('documents.upload') }}" class="btn btn-sm" style="background:var(--brand);color:#fff;border:none;border-radius:.65rem;font-weight:700">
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
                <div style="font-weight:700;font-size:.82rem;color:var(--ink)">Everything is up to date</div>
                <div class="lib-stat-lbl">Edited versions are saved automatically</div>
            </div>
        </div>
    </div>

    {{-- ── Category cards ── --}}
    <div class="lib-dept-section mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold" style="color:var(--ink);font-size:.8rem">Folders</span>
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
                <button type="button" class="p-0 border-0 bg-transparent" style="color:#c8c8d8;font-size:.7rem;line-height:1;flex:0 0 auto" onclick="event.preventDefault()" aria-label="More options"><i class="bi bi-three-dots"></i></button>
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
                        <div class="input-group input-group-sm" style="width:min(16rem,100%);border-radius:.55rem;overflow:hidden;border:1px solid var(--brand-line);">
                            <span class="input-group-text" style="background:#fff;border:0"><i class="bi bi-search" style="color:var(--brand)"></i></span>
                            <input type="search" name="q" value="{{ $search }}" class="form-control border-0" placeholder="Search by name, topic or keyword..." aria-label="Search documents" style="background:#fff">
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
                                <a href="{{ route('documents.library') }}" class="btn btn-sm" style="border:1px solid var(--brand-line);color:var(--ink-3);border-radius:.55rem">Clear</a>
                            @endif
                            <button type="button" id="libDeleteBtn" class="btn btn-sm" style="border:1px solid var(--brand-line);color:var(--danger);border-radius:.55rem" title="Delete selected" disabled>
                                <i class="bi bi-trash3"></i>
                            </button>
                            <a href="{{ route('documents.export', request()->except(['page'])) }}" class="btn btn-sm" style="border:1px solid var(--brand-line);color:var(--ink-3);border-radius:.55rem" title="Export CSV">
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
                            <th scope="col">Document name <i class="bi bi-arrow-up" style="font-size:.6rem"></i></th>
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
                            $fileType = str_contains($mime, 'pdf') || str_ends_with($filename, '.pdf') ? ['PDF', 'bi-file-earmark-pdf-fill', '#dc3545']
                                      : ($isWord ? ['Word', 'bi-file-earmark-word-fill', '#0d6efd']
                                      : (str_starts_with($mime, 'image/') ? ['Image','bi-file-earmark-image-fill','#00A868']
                                      : (str_contains($mime, 'text') || str_ends_with($filename, '.txt') ? ['Text',  'bi-file-earmark-text-fill','#6c757d']
                                      : ['File', 'bi-file-earmark-fill', '#6c757d'])));
                            $uploaderInitials = $doc->uploader?->initials() ?? '?';
                            $uploaderColor = '#00A868';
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
                                        <div style="font-size:.68rem;color:var(--ink-3)">
                                            {{ $doc->category?->name ?? $doc->suggestedCategory?->name ?? 'Uncategorized' }} / {{ $doc->department?->name ?? $doc->suggestedDepartment?->name ?? '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <div style="font-size:.75rem;color:var(--ink-3)">{{ $doc->updated_at?->format('M d, Y') ?? '—' }}</div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="lib-avatar" title="{{ $doc->uploader?->name ?? 'Unknown' }}" style="background:{{ $uploaderColor }}20;color:{{ $uploaderColor }}">{{ $uploaderInitials }}</span>
                                    <span class="lib-ver">v{{ $doc->version_number ?? '1' }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1" style="font-size:.75rem;color:var(--ink-3)">
                                    <i class="bi bi-people-fill" style="color:var(--brand)"></i>
                                    {{ $accessLabels[$accessLevel] ?? 'Only you' }}
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm p-1" style="background:none;border:none;color:var(--ink-3)" title="Actions for {{ $doc->display_title }}" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" style="border-radius:.75rem;border-color:var(--brand-line)">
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
                                <a href="{{ route('documents.upload') }}" class="btn btn-sm" style="background:var(--brand);color:#fff;border-radius:.65rem">Upload a document</a>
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
                <p class="text-muted mb-0 mt-2" style="font-size:.85rem">This permanently removes the file and its indexed passages. This action cannot be undone.</p>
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
        if (icoEl) { icoEl.className = 'bi ' + (d.icon || 'bi-file-earmark-text'); icoEl.style.color = d.iconcolor || '#00A868'; }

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



