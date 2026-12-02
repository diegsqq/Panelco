@extends('layouts.app')

@section('content')
@vite('resources/css/pages/home.css')

<div class="p3-dash" id="p3Dashboard">

    {{-- ── Welcome ── --}}
    <div class="wd-welcome">
        <div class="wd-welcome-text">
            @if(auth()->user()->created_at->diffInDays(now()) <= 3)
                <h1 class="p3-page-title wd-welcome-title">Welcome to P-ARCHIVE, {{ strtok(auth()->user()->name, ' ') }}!</h1>
                <p class="wd-welcome-sub">Get started by uploading your first document.</p>
            @else
                <h1 class="p3-page-title wd-welcome-title">Welcome back, {{ strtok(auth()->user()->name, ' ') }}!</h1>
                <p class="wd-welcome-sub">Glad to have you back! Let's get started.</p>
            @endif
        </div>
        <div class="wd-welcome-right">

            <div class="wd-welcome-actions">
                <a href="{{ route('chat.index') }}" class="wd-btn-ghost"><i class="bi bi-lightning-charge-fill"></i> Ask Lightning AI</a>
                <a href="{{ route('documents.upload') }}" class="wd-btn-primary"><i class="bi bi-cloud-arrow-up-fill"></i> Upload files</a>
            </div>
        </div>
    </div>

    {{-- ── Folders (categories) ── --}}
    <section class="wd-section" aria-labelledby="wdFoldersTitle">
        <div class="wd-section-head">
            <h2 class="wd-section-title" id="wdFoldersTitle">Folders</h2>
        </div>
        @if($categories->isEmpty())
            <div class="wd-card wd-empty"><i class="bi bi-folder2-open"></i>No folders yet — categories appear here as soon as they are added.</div>
        @else
            <div style="position:relative;">
                <button type="button" class="wd-slider-btn" data-target=".wd-folders" data-dir="-1" aria-label="Scroll folders left" style="position:absolute;left:-16px;top:50%;transform:translateY(-50%);z-index:5;"><i class="bi bi-chevron-left"></i></button>
                <div class="wd-folders">
                    @php
                        $folderCounts = [];
                        foreach ($categoryDistribution as $cd) {
                            $folderCounts[$cd->category_id] = (int) $cd->total;
                        }
                    @endphp
                    @foreach($categories as $folder)
                        <?php $catCount = $folderCounts[$folder->id] ?? 0; ?>
                        <a class="wd-folder" href="{{ route('folders.show', $folder) }}" aria-label="Open {{ $folder->name }} folder">
                            <span class="wd-folder-ico"><i class="bi bi-folder-fill"></i></span>
                            <span style="min-width:0">
                                <span class="wd-folder-name d-block">{{ $folder->name }}</span>
                                <span class="wd-folder-meta">{{ number_format($catCount) }} document{{ $catCount !== 1 ? 's' : '' }}</span>
                            </span>
                            <i class="bi bi-chevron-right wd-folder-go" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
                <button type="button" class="wd-slider-btn" data-target=".wd-folders" data-dir="1" aria-label="Scroll folders right" style="position:absolute;right:-16px;top:50%;transform:translateY(-50%);z-index:5;"><i class="bi bi-chevron-right"></i></button>
            </div>
        @endif
    </section>

    {{-- ── Recent files ── --}}
    <section class="wd-section" aria-labelledby="wdRecentTitle">
        <div class="wd-section-head">
            <h2 class="wd-section-title" id="wdRecentTitle">Recent files</h2>
        </div>
        @if($recentFiles->isEmpty())
            <div class="wd-card wd-empty"><i class="bi bi-file-earmark-arrow-up"></i>No files yet. Upload your first document to get started.</div>
        @else
            <div class="wd-recents">
                @foreach($recentFiles as $file)
                    @php
                        $mime = $file->mime_type ?? '';
                        $fileIcon = str_contains($mime, 'pdf') ? ['bi-file-earmark-pdf-fill', 'var(--danger)']
                                  : (str_contains($mime, 'word') ? ['bi-file-earmark-word-fill', '#2b579a']
                                  : (str_starts_with($mime, 'image/') ? ['bi-file-earmark-image-fill', 'var(--brand)']
                                  : (str_contains($mime, 'text') ? ['bi-file-earmark-text-fill', 'var(--ink-3)']
                                  : ['bi-file-earmark-fill', 'var(--ink-3)'])));
                        $fileSize = $file->file_size >= 1048576 ? number_format($file->file_size / 1048576, 1) . ' MB' : number_format($file->file_size / 1024, 0) . ' KB';
                    @endphp
                    <a class="wd-recent" href="{{ route('documents.edit-content', $file) }}">
                        <span class="wd-recent-ico"><i class="bi {{ $fileIcon[0] }}" style="color:{{ $fileIcon[1] }}"></i></span>
                        <span style="min-width:0">
                            <span class="wd-recent-name d-block">{{ $file->display_title }}</span>
                            <span class="wd-recent-meta">{{ $fileSize }} · {{ $file->updated_at?->format('M j, Y') ?? '—' }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ── Shared files ── --}}
    <section class="wd-section" aria-labelledby="wdSharedTitle">
        <div class="wd-section-head">
            <h2 class="wd-section-title" id="wdSharedTitle">Shared files</h2>
            <a href="{{ route('documents.library', ['shared' => 1]) }}" class="wd-filter"><i class="bi bi-arrow-right"></i> View all</a>
        </div>
        @if($sharedFiles->isEmpty())
            <div class="wd-card wd-empty"><i class="bi bi-people"></i>No shared files yet. Documents shared with you will appear here.</div>
        @else
            <div class="wd-recents">
                @foreach($sharedFiles as $file)
                    @php
                        $mime = $file->mime_type ?? '';
                        $fileIcon = str_contains($mime, 'pdf') ? ['bi-file-earmark-pdf-fill', 'var(--danger)']
                                  : (str_contains($mime, 'word') ? ['bi-file-earmark-word-fill', '#2b579a']
                                  : (str_starts_with($mime, 'image/') ? ['bi-file-earmark-image-fill', 'var(--brand)']
                                  : (str_contains($mime, 'text') ? ['bi-file-earmark-text-fill', 'var(--ink-3)']
                                  : ['bi-file-earmark-fill', 'var(--ink-3)'])));
                        $fileSize = $file->file_size >= 1048576 ? number_format($file->file_size / 1048576, 1) . ' MB' : number_format($file->file_size / 1024, 0) . ' KB';
                    @endphp
                    <a class="wd-recent" href="{{ route('documents.edit-content', $file) }}">
                        <span class="wd-recent-ico"><i class="bi {{ $fileIcon[0] }}" style="color:{{ $fileIcon[1] }}"></i></span>
                        <span style="min-width:0">
                            <span class="wd-recent-name d-block">{{ $file->display_title }}</span>
                            <span class="wd-recent-meta">{{ $fileSize }} · {{ $file->uploader?->name ?? 'Unknown' }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ── All files ── --}}
    <section class="wd-section" aria-labelledby="wdAllTitle">
        <div class="wd-section-head">
            <h2 class="wd-section-title" id="wdAllTitle">All files</h2>
            <a href="{{ route('documents.library') }}" class="wd-filter"><i class="bi bi-arrow-right"></i> View all</a>
        </div>
        <div class="wd-card">
            @if($allFiles->isEmpty())
                <div class="wd-empty"><i class="bi bi-inbox"></i>No files to show yet.</div>
            @else
                <div class="wd-table-wrap">
                    <table class="table wd-table mb-0">
                        <caption class="visually-hidden">All files</caption>
                        <thead>
                            <tr>
                                @php
                                    $curSort = $sort ?? 'updated_at';
                                    $curDir = $dir ?? 'desc';
                                    $sortLink = function (string $col) use ($curSort, $curDir) {
                                        $next = ($curSort === $col && $curDir === 'asc') ? 'desc' : 'asc';
                                        return request()->fullUrlWithQuery(['sort' => $col, 'dir' => $next]);
                                    };
                                @endphp
                                <th scope="col" style="cursor:pointer">
                                    <a href="{{ $sortLink('title') }}" class="text-decoration-none d-flex align-items-center gap-1">
                                        File name @if($curSort === 'title')<i class="bi bi-arrow-{{ $curDir === 'asc' ? 'up' : 'down' }}-short" style="font-size:var(--fs-meta)"></i>@else<i class="bi bi-arrow-down-up" style="font-size:var(--fs-meta);opacity:.45"></i>@endif
                                    </a>
                                </th>
                                <th scope="col" style="width:180px;cursor:pointer">
                                    <a href="{{ $sortLink('category') }}" class="text-decoration-none d-flex align-items-center gap-1">
                                        Categories @if($curSort === 'category')<i class="bi bi-arrow-{{ $curDir === 'asc' ? 'up' : 'down' }}-short" style="font-size:var(--fs-meta)"></i>@else<i class="bi bi-arrow-down-up" style="font-size:var(--fs-meta);opacity:.45"></i>@endif
                                    </a>
                                </th>
                                <th scope="col" style="width:230px;cursor:pointer">
                                    <a href="{{ $sortLink('uploader') }}" class="text-decoration-none d-flex align-items-center gap-1">
                                        Shared by @if($curSort === 'uploader')<i class="bi bi-arrow-{{ $curDir === 'asc' ? 'up' : 'down' }}-short" style="font-size:var(--fs-meta)"></i>@else<i class="bi bi-arrow-down-up" style="font-size:var(--fs-meta);opacity:.45"></i>@endif
                                    </a>
                                </th>
                                <th scope="col" style="width:160px;cursor:pointer">
                                    <a href="{{ $sortLink('updated_at') }}" class="text-decoration-none d-flex align-items-center gap-1">
                                        Last modified @if($curSort === 'updated_at')<i class="bi bi-arrow-{{ $curDir === 'asc' ? 'up' : 'down' }}-short" style="font-size:var(--fs-meta)"></i>@else<i class="bi bi-arrow-down-up" style="font-size:var(--fs-meta);opacity:.45"></i>@endif
                                    </a>
                                </th>
                                <th scope="col" style="width:125px;cursor:pointer">
                                    <a href="{{ $sortLink('file_size') }}" class="text-decoration-none d-flex align-items-center gap-1">
                                        Size @if($curSort === 'file_size')<i class="bi bi-arrow-{{ $curDir === 'asc' ? 'up' : 'down' }}-short" style="font-size:var(--fs-meta)"></i>@else<i class="bi bi-arrow-down-up" style="font-size:var(--fs-meta);opacity:.45"></i>@endif
                                    </a>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allFiles as $file)
                                @php
                                    $mime = $file->mime_type ?? '';
                                    $rowIcon = str_contains($mime, 'pdf') ? ['bi-file-earmark-pdf-fill', 'var(--danger)']
                                             : (str_contains($mime, 'word') ? ['bi-file-earmark-word-fill', '#2b579a']
                                             : (str_starts_with($mime, 'image/') ? ['bi-file-earmark-image-fill', 'var(--brand)']
                                             : (str_contains($mime, 'text') ? ['bi-file-earmark-text-fill', 'var(--ink-3)']
                                             : ['bi-file-earmark-fill', 'var(--ink-3)'])));
                                    $rowSize = $file->file_size >= 1048576 ? number_format($file->file_size / 1048576, 1) . ' MB' : number_format($file->file_size / 1024, 0) . ' KB';
                                    $rowInitials = $file->uploader?->initials() ?? '?';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="wd-name-cell">
                                            <span class="wd-name-ico"><i class="bi {{ $rowIcon[0] }}" style="color:{{ $rowIcon[1] }}"></i></span>
                                            <span class="wd-name-text">
                                                <a class="wd-name-link" href="{{ route('documents.edit-content', $file) }}" title="{{ $file->display_title }}">{{ $file->display_title }}</a>
                                            </span>
                                        </div>
                                    </td>
                                    <td><span class="wd-cat"><i class="bi bi-folder-fill"></i> {{ $file->category?->name ?? 'Uncategorized' }}</span></td>
                                    <td>
                                        <div class="wd-shared">
                                            <span class="wd-avatar">{{ $rowInitials }}</span>
                                            <span class="wd-shared-name">{{ $file->uploader?->name ?? 'Unknown' }}</span>
                                        </div>
                                    </td>
                                    <td class="wd-modified text-nowrap">{{ $file->updated_at?->format('d F Y') ?? '—' }}</td>
                                    <td class="wd-modified text-nowrap">
                                        <span class="wd-size-cell">
                                            {{ $rowSize }}
                                            <span class="dropdown d-inline-block">
                                                <button class="btn btn-link p-0 wd-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $file->display_title }}"><i class="bi bi-three-dots-vertical"></i></button>
                                                <ul class="dropdown-menu dropdown-menu-end" style="border-radius:var(--radius-lg);border-color:var(--brand-line)">
                                                    <li><a class="dropdown-item" href="{{ route('documents.edit-content', $file) }}"><i class="bi bi-pencil-square me-2"></i>Open in editor</a></li>
                                                <li><a class="dropdown-item" href="{{ route('documents.clone', $file) }}"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                                                    <li><button type="button" class="dropdown-item text-danger" data-delete-url="{{ route('documents.destroy', $file) }}" onclick="if(confirm('Delete this document?')){var f=document.getElementById('wdDelForm');f.action=this.getAttribute('data-delete-url');f.submit();}"><i class="bi bi-trash me-2"></i>Delete</button></li>
                                                </ul>
                                            </span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

</div>

{{-- ── Right-click create menu ── --}}
<div class="wd-ctx" id="wdContextMenu" aria-hidden="true">
    <div class="wd-ctx-panel wd-ctx-main" role="menu" aria-label="Create menu">
        <button type="button" class="wd-ctx-item" role="menuitem" data-wd-action="new-folder" title="Creates a new empty folder to organize your files.">
            <span class="wd-ctx-ico"><i class="bi bi-folder-plus"></i></span><span class="wd-ctx-label">New folder</span><span class="wd-ctx-key">Alt+C then F</span>
        </button>
        <button type="button" class="wd-ctx-item" role="menuitem" data-wd-action="file-upload" title="Lets you pick individual files from your computer to save in Google Drive.">
            <span class="wd-ctx-ico"><i class="bi bi-file-earmark-arrow-up"></i></span><span class="wd-ctx-label">File upload</span><span class="wd-ctx-key">Alt+C then U</span>
        </button>
        <button type="button" class="wd-ctx-item" role="menuitem" data-wd-action="folder-upload" title="Lets you upload an entire folder and all of its contents at once.">
            <span class="wd-ctx-ico"><i class="bi bi-folder-symlink"></i></span><span class="wd-ctx-label">Folder upload</span><span class="wd-ctx-key">Alt+C then I</span>
        </button>
    </div>
</div>

{{-- ── New folder modal ── --}}
<div class="modal fade" id="wdNewFolderModal" tabindex="-1" aria-labelledby="wdNewFolderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;width:calc(100% - 2rem)">
        <div class="modal-content p3-modal">
            <form method="POST" action="{{ route('categories.store') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="dashboard">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="wdNewFolderModalLabel"><i class="bi bi-folder-plus me-2" style="color:var(--brand)"></i>New folder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="wdNewFolderName">Folder name</label>
                        <input id="wdNewFolderName" name="name" class="form-control" maxlength="255" placeholder="e.g. Maintenance" required autofocus>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold" for="wdNewFolderParent">Inside <span class="text-muted fw-normal">(optional)</span></label>
                        <select id="wdNewFolderParent" name="parent_id" class="form-select">
                            <option value="">— Top level —</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-lg me-1"></i>Create folder</button>
                </div>
            </form>
        </div>
    </div>
</div>



{{-- ── Password reset approved popup ── --}}
@php
    $approvedResetNotification = null;
    if (auth()->check()) {
        $approvedResetNotification = auth()->user()->unreadNotifications()->where('type', 'password_reset_approved')->first();
    }
@endphp
@if($approvedResetNotification)
<div class="modal fade" id="passwordResetPopup" tabindex="-1" aria-labelledby="passwordResetPopupLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:var(--radius-lg);overflow:hidden;">
            <div class="modal-header" style="background:var(--brand-ink);color:#fff;border:0;">
                <h5 class="modal-title" id="passwordResetPopupLabel"><i class="bi bi-check-circle-fill me-2"></i>Password Reset Approved</h5>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <i class="bi bi-key-fill" style="font-size:3rem;color:var(--brand-ink);"></i>
                </div>
                <p class="fw-semibold mb-3">Your password has been reset to the default.</p>
                <div class="card border-0 bg-light p-3 mb-3" style="border-radius:var(--radius-lg);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Login ID</span>
                        <span class="fw-bold" style="font-size:var(--fs-section);color:var(--brand-ink);">{{ auth()->user()->employee_id }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Default Password</span>
                        <span class="fw-bold" style="font-size:var(--fs-section);color:var(--brand-ink);">P@55w0rd</span>
                    </div>
                </div>
                <p class="text-muted small mb-0">Please change your password after logging in for security.</p>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal" id="passwordResetPopupClose">
                    <i class="bi bi-check-lg me-1"></i>Got it
                </button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var modal = new bootstrap.Modal(document.getElementById('passwordResetPopup'));
    modal.show();
    document.getElementById('passwordResetPopupClose').addEventListener('click', function () {
        fetch('/notifications/{{ $approvedResetNotification->id }}/read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'), 'Accept': 'application/json' },
            credentials: 'same-origin',
        });
    });
})();
</script>
@endif

<script>
(function () {
    var strip = document.querySelector('.wd-folders');
    if (!strip) return;
    function update() {
        // no-op hint removed
    }
    strip.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
})();
</script>

<script>
(function () {
    document.querySelectorAll('.wd-slider-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-target'));
            if (!target) return;
            var dir = parseInt(btn.getAttribute('data-dir'), 10);
            var scrollAmount = target.clientWidth * 0.8;
            target.scrollBy({ left: dir * scrollAmount, behavior: 'smooth' });
        });
    });

    // Disable slider buttons at scroll boundaries
    document.querySelectorAll('.wd-folders, .wd-recents').forEach(function (strip) {
        var parent = strip.parentElement;
        if (!parent) return;
        var leftBtn = parent.querySelector('.wd-slider-btn[data-dir="-1"]');
        var rightBtn = parent.querySelector('.wd-slider-btn[data-dir="1"]');
        if (!leftBtn || !rightBtn) return;

        function updateButtons() {
            var atStart = strip.scrollLeft <= 1;
            var atEnd = strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 4;
            leftBtn.disabled = atStart;
            rightBtn.disabled = atEnd;
        }
        strip.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);
        updateButtons();
    });
})();
</script>

<script>
(function () {
    var dash = document.getElementById('p3Dashboard');
    var menu = document.getElementById('wdContextMenu');
    var folderModalEl = document.getElementById('wdNewFolderModal');
    var folderModal = folderModalEl && window.bootstrap ? new bootstrap.Modal(folderModalEl) : null;
    var uploadUrl = @json(route('documents.upload'));
    var folderUrl = @json(route('categories.create'));
    var chordArmed = false;
    var chordTimer = null;

    if (!dash || !menu) return;

    function closeMenu() {
        menu.classList.remove('open');
        menu.setAttribute('aria-hidden', 'true');
    }

    function openMenu(x, y) {
        menu.classList.add('open');
        menu.setAttribute('aria-hidden', 'false');
        menu.style.left = x + 'px';
        menu.style.top = y + 'px';
    }

    function isTyping(el) {
        return !!el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT' || el.isContentEditable);
    }

    function runAction(action) {
        closeMenu();
        switch (action) {
            case 'new-folder':
                if (folderModal) folderModal.show();
                else window.location.href = folderUrl;
                break;
            case 'file-upload':
                window.location.href = uploadUrl;
                break;
            case 'folder-upload':
                window.location.href = uploadUrl + '?mode=folder';
                break;
        }
    }

    dash.addEventListener('contextmenu', function (e) {
        e.preventDefault();
        openMenu(e.clientX, e.clientY);
    });

    document.addEventListener('contextmenu', function (e) {
        if (!menu.contains(e.target) && !dash.contains(e.target)) closeMenu();
    });

    document.addEventListener('click', function (e) {
        if (menu.classList.contains('open') && !menu.contains(e.target)) closeMenu();
    });

    menu.addEventListener('click', function (e) {
        var item = e.target.closest('[data-wd-action]');
        if (!item) return;
        e.preventDefault();
        e.stopPropagation();
        runAction(item.getAttribute('data-wd-action'));
    });

    window.addEventListener('scroll', closeMenu, true);
    window.addEventListener('resize', closeMenu);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeMenu();
            return;
        }
        if (chordArmed) {
            var chord = { KeyF: 'new-folder', KeyU: 'file-upload', KeyI: 'folder-upload' };
            var action = chord[e.code];
            chordArmed = false;
            clearTimeout(chordTimer);
            if (action && !isTyping(e.target)) {
                e.preventDefault();
                runAction(action);
                return;
            }
        }
        if (e.altKey && e.code === 'KeyC' && !isTyping(e.target)) {
            chordArmed = true;
            clearTimeout(chordTimer);
            chordTimer = setTimeout(function () { chordArmed = false; }, 3000);
        }
    });

    folderModalEl && folderModalEl.addEventListener('show.bs.modal', function () {
        var input = document.getElementById('wdNewFolderName');
        if (input) setTimeout(function () { input.focus(); }, 120);
    });
})();
</script>

<form id="wdDelForm" method="POST" style="display:none">@csrf @method('DELETE')</form>
@endsection
