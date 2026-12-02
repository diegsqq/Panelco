@extends('layouts.app')
@section('content')
@php
    $folderMode = request('mode') === 'folder';
    $maxKb = (int) config('smartdocs.upload.max_kb', 1048576);
    $maxLabel = $maxKb >= 1048576
        ? rtrim(rtrim(number_format($maxKb / 1048576, 2), '0'), '.') . ' GB'
        : number_format($maxKb / 1024, 0) . ' MB';
    $selectedAccess = old('access_level', 'private');
    $selectedUsers  = array_map('intval', (array) old('user_ids', []));
    $accessOptions  = [
        'private'       => ['label' => 'Only you',                    'hint' => 'Private; only you can access this document.'],
        'department'    => ['label' => 'Your department',              'hint' => 'Accessible to people in your department.'],
        'all_employees' => ['label' => 'Everyone in the organization', 'hint' => 'Accessible to all internal users.'],
    ];
@endphp

<style>
.up-page { max-width: 900px; margin: 0 auto; padding: .75rem 1rem 3rem; }
.up-page-title { font-size: 2rem; font-weight: 800; color: #111; margin: 0 0 .25rem; }
.up-page-sub   { font-size: .875rem; color: var(--ink-3); margin: 0 0 2rem; }
[data-theme="dark"] .up-page-title { color: var(--ink); }
[data-theme="dark"] .up-page-sub   { color: var(--ink-3); }

.up-btn-primary {
    display: inline-flex; align-items: center; gap: .5rem;
    background: var(--brand); color: #fff; border: none;
    border-radius: .7rem; padding: .65rem 1.35rem;
    font-size: .9rem; font-weight: 700; cursor: pointer;
    transition: background .15s; box-shadow: 0 2px 8px rgba(0,168,104,.2);
}
.up-btn-primary:hover:not(:disabled) { background: var(--brand-ink); color: #fff; }
.up-btn-primary:disabled { opacity: .55; cursor: not-allowed; }

.up-section {
    background: #fff; border: 1px solid #e3ede6;
    border-radius: 1rem; padding: 1.75rem;
    margin-bottom: 1.25rem; overflow: visible;
}
[data-theme="dark"] .up-section { background: var(--surface); border-color: var(--line); }

.up-step-num {
    display: inline-flex; align-items: center; justify-content: center;
    width: 28px; height: 28px; border-radius: 50%;
    background: var(--brand-soft); color: var(--brand-ink);
    font-size: .78rem; font-weight: 800; flex: 0 0 28px;
}
[data-theme="dark"] .up-step-num { background: var(--surface-2); color: var(--brand-ink); }
.up-step-title { font-size: 1.1rem; font-weight: 700; color: #111; margin: 0; }
[data-theme="dark"] .up-step-title { color: var(--ink); }
.up-step-sub   { font-size: .8rem; color: #6e9e82; margin: .15rem 0 0; }

.up-zone {
    border: 2px dashed #b9dfc6; border-radius: .85rem;
    background: #f7fbf8; min-height: 160px;
    display: flex; align-items: center; justify-content: center;
    flex-direction: column; text-align: center;
    padding: 2rem 1.5rem; cursor: pointer;
    transition: border-color .15s, background .15s;
}
[data-theme="dark"] .up-zone { background: #0f1a14; border-color: var(--line); }
.up-zone:hover,.up-zone.dragging { border-color: var(--brand); background: var(--brand-soft); }
.up-zone.filled { border-style: solid; border-color: #cfe9d7; background: #fff; cursor: default; }
.up-zone-ico {
    width: 48px; height: 48px; border-radius: 14px;
    background: var(--brand-soft); color: var(--brand);
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 1.5rem; margin-bottom: .75rem; transition: transform .2s;
}
.up-zone:hover .up-zone-ico { transform: translateY(-3px); }
[data-theme="dark"] .up-zone-ico { background: var(--surface-2); color: var(--brand-ink); }
.up-zone-title { font-weight: 700; font-size: .95rem; color: #111; margin: 0 0 .3rem; }
[data-theme="dark"] .up-zone-title { color: var(--ink); }
.up-zone-sub   { font-size: .78rem; color: #6e9e82; margin: 0 0 1rem; }

.up-zone-btn {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .45rem .95rem; border-radius: .6rem;
    font-size: .82rem; font-weight: 600; cursor: pointer;
    border: 1.5px solid var(--brand); background: var(--brand); color: #fff;
    transition: background .15s;
}
.up-zone-btn:hover { background: var(--brand-ink); border-color: var(--brand-ink); }
.up-zone-btn.secondary { background: transparent; color: var(--brand-ink); border-color: #b9dfc6; }
.up-zone-btn.secondary:hover { background: var(--brand-soft); border-color: var(--brand); }

.up-info-box { padding-left: 1.25rem; }
.up-info-title { font-size: .78rem; font-weight: 700; color: #111; letter-spacing: .4px; margin-bottom: .9rem; }
[data-theme="dark"] .up-info-title { color: var(--ink); }
.up-info-row { display: flex; align-items: flex-start; gap: .6rem; margin-bottom: .8rem; }
.up-info-ico { width: 28px; height: 28px; flex: 0 0 28px; border-radius: 7px; background: var(--brand-soft); color: var(--brand); display: inline-flex; align-items: center; justify-content: center; font-size: .82rem; }
[data-theme="dark"] .up-info-ico { background: var(--surface-2); color: var(--brand-ink); }
.up-info-row-label { font-size: .82rem; font-weight: 600; color: #111; }
[data-theme="dark"] .up-info-row-label { color: var(--ink); }
.up-info-row-hint  { font-size: .73rem; color: #6e9e82; margin-top: .05rem; }

.up-file-list { display: flex; flex-direction: column; gap: .4rem; max-height: 160px; overflow-y: auto; width: 100%; }
.up-file-tile { display: flex; align-items: center; gap: .65rem; padding: .5rem .65rem; background: #fff; border: 1px solid #dde8e1; border-radius: .55rem; }
[data-theme="dark"] .up-file-tile { background: var(--surface-2); border-color: var(--brand-ink); }
.up-file-ico  { width: 32px; height: 32px; flex: 0 0 32px; border-radius: 8px; background: var(--brand-soft); color: var(--brand); display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; }
.up-file-name { font-size: .82rem; font-weight: 600; color: #111; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1 1 auto; min-width: 0; }
[data-theme="dark"] .up-file-name { color: var(--ink); }
.up-file-size { font-size: .68rem; color: #6e9e82; white-space: nowrap; }
.up-remove { border: none; background: transparent; color: #9ab0a0; font-size: .78rem; padding: .2rem .35rem; border-radius: .3rem; cursor: pointer; }
.up-remove:hover { color: var(--danger); }

.up-progress { height: 3px; background: var(--brand-soft); border-radius: 2px; overflow: hidden; opacity: 0; transition: opacity .2s; margin-top: .75rem; }
.up-progress.on { opacity: 1; }
.up-progress-bar { height: 100%; width: 0%; background: linear-gradient(90deg,var(--brand),var(--brand)); border-radius: 2px; transition: width .3s; }

.up-hint-strip {
    display: flex; align-items: center; gap: .6rem;
    background: var(--brand-soft); border: 1px solid var(--brand-line); border-radius: .6rem;
    padding: .6rem .9rem; font-size: .8rem; color: #2d6b4a; margin-bottom: 1.1rem;
}
[data-theme="dark"] .up-hint-strip { background: #0f1a14; border-color: var(--line); color: var(--ink-3); }

/* Details grid */
.up-details-row {
    display: grid;
    grid-template-columns: 2fr 1.5fr 1.5fr 1.5fr;
    gap: 1px;
    border: 1px solid #e3ede6;
    border-radius: .85rem;
    background: #e3ede6;
    overflow: visible;
    position: relative;
}
[data-theme="dark"] .up-details-row { border-color: var(--line); background: var(--line); }
.up-details-cell {
    background: #fff; padding: .85rem 1rem;
    display: flex; flex-direction: column; gap: .3rem; min-width: 0;
    position: relative;
}
[data-theme="dark"] .up-details-cell { background: var(--surface); }
.up-details-row > .up-details-cell:first-child { border-radius: .85rem 0 0 .85rem; }
.up-details-row > .up-details-cell:last-child  { border-radius: 0 .85rem .85rem 0; }

.up-field-label { font-size: .75rem; font-weight: 600; color: #374a3e; margin: 0; }
[data-theme="dark"] .up-field-label { color: var(--ink-3); }
.badge-ai {
    display: inline-flex; align-items: center; gap: .2rem;
    font-size: .6rem; font-weight: 700; letter-spacing: .3px;
    background: var(--brand-soft); color: var(--brand-ink); border: 1px solid #b9dfc6;
    border-radius: .9rem; padding: .1rem .4rem; margin-left: .3rem;
}
.up-field-input {
    border: none; outline: none; background: transparent;
    font-size: .9rem; color: #111; width: 100%; padding: 0;
}
[data-theme="dark"] .up-field-input { color: var(--ink); }
.up-field-input::placeholder { color: #aabdb4; }
.up-field-select {
    border: none; outline: none; background: transparent;
    font-size: .9rem; color: #111; width: 100%; padding: 0;
    -webkit-appearance: none; appearance: none; cursor: pointer;
}
[data-theme="dark"] .up-field-select { color: var(--ink); }

/* Access dropdown */
.up-access-trigger {
    display: flex; align-items: center; justify-content: space-between; gap: .4rem;
    background: transparent; border: none; padding: 0; width: 100%;
    font-size: .9rem; color: #111; cursor: pointer; text-align: left;
}
[data-theme="dark"] .up-access-trigger { color: var(--ink); }
.up-access-trigger i { font-size: .7rem; color: #6e9e82; flex: 0 0 auto; }

.up-access-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    min-width: 290px;
    background: #fff;
    border: 1px solid var(--brand-line);
    border-radius: .85rem;
    padding: .4rem;
    box-shadow: 0 8px 28px rgba(0,0,0,.13);
    z-index: 9999;
    flex-direction: column;
    gap: .2rem;
}
[data-theme="dark"] .up-access-dropdown { background: var(--surface-2); border-color: var(--brand-ink); box-shadow: 0 8px 28px rgba(0,0,0,.45); }
.up-access-dropdown.open { display: flex; }

.up-access-opt {
    display: flex; align-items: flex-start; gap: .6rem;
    padding: .6rem .75rem; border-radius: .6rem; cursor: pointer;
    transition: background .12s;
}
.up-access-opt:hover { background: var(--brand-soft); }
[data-theme="dark"] .up-access-opt:hover { background: var(--surface-2); }
.up-access-opt.selected { background: var(--brand-soft); }
[data-theme="dark"] .up-access-opt.selected { background: var(--brand-soft); }
.up-access-chk { color: var(--brand); font-size: .85rem; margin-top: .15rem; flex: 0 0 16px; }
.up-access-opt-label { font-size: .84rem; font-weight: 600; color: #111; }
[data-theme="dark"] .up-access-opt-label { color: var(--ink); }
.up-access-opt-hint  { font-size: .72rem; color: #6e9e82; margin-top: .1rem; }

.up-status-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: 1rem; flex-wrap: wrap; }
.up-status-left { display: flex; align-items: center; gap: .5rem; font-size: .78rem; color: #6e9e82; }
.up-status-left i { color: var(--brand); }
.up-files-count { font-size: .78rem; color: #9ab0a0; }
.up-analyzing { display: none; align-items: center; gap: .5rem; font-size: .75rem; color: var(--brand-ink); margin-top: .6rem; }
.up-analyzing.on { display: flex; }

#uploadForm > div:nth-child(3),
#uploadForm > div:nth-child(4) {
    margin-top: -1rem;
}
</style>

<div class="up-page">
<form id="uploadForm" method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
@csrf

{{-- Header --}}
<div class="d-flex align-items-start justify-content-between gap-3 mb-2">
    <div>
        <h1 class="up-page-title">Upload documents</h1>
        <p class="up-page-sub">Upload files or a whole folder — details are suggested for single files; edit anything before uploading.</p>
    </div>
    <button class="up-btn-primary flex-shrink-0" id="submitBtn" type="submit" disabled>
        <i class="bi bi-cloud-arrow-up"></i>Upload &amp; Queue
    </button>
</div>

{{-- Step 1 --}}
<div class="up-section">
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="up-step-num">01</span>
        <div>
            <div class="up-step-title">Choose files</div>
            <div class="up-step-sub">Add individual files or upload an entire folder.</div>
        </div>
    </div>
    <div class="row g-3 align-items-start">
        <div class="col-lg-8">
            <div id="dropZone" class="up-zone" role="button" tabindex="0" aria-label="Choose files to upload">
                <div id="zoneIdle" class="d-flex flex-column align-items-center">
                    <div class="up-zone-ico"><i class="bi bi-cloud-arrow-up"></i></div>
                    <p class="up-zone-title">Drag &amp; drop your files here</p>
                    <p class="up-zone-sub">Choose files or a folder to get started</p>
                    <div class="d-flex gap-2 flex-wrap justify-content-center">
                        <button type="button" class="up-zone-btn" onclick="event.stopPropagation();document.getElementById('file').click()">
                            <i class="bi bi-file-earmark-plus"></i>Choose files
                        </button>
                        <button type="button" class="up-zone-btn secondary" onclick="event.stopPropagation();document.getElementById('folderInput').click()">
                            <i class="bi bi-folder2-open"></i>Choose folder
                        </button>
                    </div>
                </div>
                <div id="zoneFile" class="d-none w-100">
                    <div class="up-file-list" id="fileList"></div>
                    <div class="up-analyzing" id="analyzingLine">
                        <span class="spinner-border spinner-border-sm" style="width:.75rem;height:.75rem"></span>
                        Reading document and suggesting details…
                    </div>
                </div>
            </div>
            <div class="up-progress mt-2" id="upProgress"><div class="up-progress-bar"></div></div>
            <div id="fileSummary" class="up-files-count mt-2"></div>
        </div>
        <div class="col-lg-4">
            <div class="up-info-box">
                <div class="up-info-title">Good to know</div>
                <div class="up-info-row">
                    <div class="up-info-ico"><i class="bi bi-file-earmark-check"></i></div>
                    <div><div class="up-info-row-label">Supported formats</div><div class="up-info-row-hint">PDF · DOCX · TXT · PNG · JPEG</div></div>
                </div>
                <div class="up-info-row">
                    <div class="up-info-ico"><i class="bi bi-hdd"></i></div>
                    <div><div class="up-info-row-label">Up to {{ $maxLabel }}</div><div class="up-info-row-hint">Per upload</div></div>
                </div>
                <div class="up-info-row">
                    <div class="up-info-ico"><i class="bi bi-files"></i></div>
                    <div><div class="up-info-row-label">Multiple files welcome</div><div class="up-info-row-hint">Select files together or use a folder.</div></div>
                </div>
            </div>
        </div>
    </div>
    <input id="file"        name="file[]" type="file" class="d-none" accept=".pdf,.docx,.txt,.png,.jpg,.jpeg" multiple @if($folderMode) webkitdirectory directory @endif required>
    <input id="folderInput" name="file[]" type="file" class="d-none" accept=".pdf,.docx,.txt,.png,.jpg,.jpeg" multiple webkitdirectory directory>
    <input type="hidden" name="file_last_modified" id="fileLastModified" value="">
    @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

{{-- Step 2 --}}
<div class="up-section">
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="up-step-num">02</span>
        <div class="up-step-title">Document details <span class="text-muted fw-normal" style="font-size:.8rem">— all optional, all editable</span></div>
    </div>

    <div class="up-hint-strip" id="detailsHint">
        <i class="bi bi-info-circle" style="color:var(--brand);flex:0 0 auto"></i>
        <span id="detailsHintText">Pick a file first and P-ARCHIVE will fill these in for you.</span>
    </div>

    <div class="up-details-row">
        {{-- Title --}}
        <div class="up-details-cell">
            <label class="up-field-label" for="title">
                Title <span class="badge-ai d-none" id="badgeTitle"><i class="bi bi-stars"></i>AI</span>
            </label>
            <input id="title" name="title" class="up-field-input" value="{{ old('title') }}" maxlength="255" placeholder="Leave blank to use the filename" autocomplete="off">
        </div>

        {{-- Category --}}
        <div class="up-details-cell">
            <label class="up-field-label" for="category_id">
                Category <span class="badge-ai d-none" id="badgeCategory"><i class="bi bi-stars"></i>AI</span>
            </label>
            <select id="category_id" name="category_id" class="up-field-select">
                <option value="">— None —</option>
                @foreach ($categories as $c)
                <option value="{{ $c->id }}" {{ (string) old('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Access level --}}
        <div class="up-details-cell" style="position:relative">
            <label class="up-field-label">Access level</label>
            <input type="hidden" id="accessLevelInput" name="access_level" value="{{ $selectedAccess }}">
            <button type="button" class="up-access-trigger" id="accessTrigger">
                <span id="accessLabelText">{{ $accessOptions[$selectedAccess]['label'] ?? 'Only you' }}</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="up-access-dropdown" id="accessDropdown">
                @foreach($accessOptions as $val => $opt)
                <div class="up-access-opt {{ $selectedAccess === $val ? 'selected' : '' }}" data-value="{{ $val }}" data-label="{{ $opt['label'] }}">
                    <i class="bi bi-check2 up-access-chk {{ $selectedAccess !== $val ? 'invisible' : '' }}"></i>
                    <div>
                        <div class="up-access-opt-label">{{ $opt['label'] }}</div>
                        <div class="up-access-opt-hint">{{ $opt['hint'] }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Date --}}
        <div class="up-details-cell">
            <label class="up-field-label" for="document_date">
                Document date <span class="badge-ai d-none" id="badgeDate"><i class="bi bi-stars"></i>AI</span>
            </label>
            <input id="document_date" name="document_date" type="date" class="up-field-input" value="{{ old('document_date') }}">
        </div>
    </div>

    <div class="up-status-bar">
        <div class="up-status-left">
            <i class="bi bi-lock-fill"></i>
            <span id="accessStatusText">Access will be set to <strong>Only you</strong> when you upload.</span>
        </div>
        <div class="up-files-count" id="filesCountText">No files selected</div>
    </div>
</div>

</form>
</div>

<template id="fileTileTemplate">
    <div class="up-file-tile">
        <span class="up-file-ico"><i class="bi bi-file-earmark-fill"></i></span>
        <span class="up-file-name"></span>
        <span class="up-file-size ms-auto"></span>
        <button type="button" class="up-remove ms-2" title="Remove"><i class="bi bi-x-lg"></i></button>
    </div>
</template>

<script>
(function () {
    var zone           = document.getElementById('dropZone');
    var input          = document.getElementById('file');
    var folderInput    = document.getElementById('folderInput');
    var zoneIdle       = document.getElementById('zoneIdle');
    var zoneFile       = document.getElementById('zoneFile');
    var fileList       = document.getElementById('fileList');
    var fileSummary    = document.getElementById('fileSummary');
    var filesCountText = document.getElementById('filesCountText');
    var analyzingLine  = document.getElementById('analyzingLine');
    var progress       = document.getElementById('upProgress');
    var submitBtn      = document.getElementById('submitBtn');
    var detailsHintText = document.getElementById('detailsHintText');

    var titleInput      = document.getElementById('title');
    var categorySel     = document.getElementById('category_id');
    var dateInput       = document.getElementById('document_date');
    var accessInput     = document.getElementById('accessLevelInput');
    var accessLabelText = document.getElementById('accessLabelText');
    var accessTrigger   = document.getElementById('accessTrigger');
    var accessDropdown  = document.getElementById('accessDropdown');
    var accessStatusText = document.getElementById('accessStatusText');

    var suggestUrl = @json(route('documents.suggest'));
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var MAX_BYTES = {{ $maxKb * 1024 }};
    var abortCtrl = null, seq = 0;
    var touched = { title: false, category: false, date: false };

    // ── Helpers ──────────────────────────────────────────────────────────
    function ext(name) { var p = name.split('.'); return p.length > 1 ? p.pop().toLowerCase() : ''; }
    function humanSize(b) {
        return b >= 1073741824 ? (b/1073741824).toFixed(1)+' GB'
             : b >= 1048576    ? (b/1048576).toFixed(1)+' MB'
             :                   (b/1024).toFixed(1)+' KB';
    }
    var EXT_ICONS = {
        pdf:  ['bi-file-earmark-pdf-fill',  '#dc3545','#fdeaea'],
        docx: ['bi-file-earmark-word-fill', '#0d6efd','#e7f0ff'],
        doc:  ['bi-file-earmark-word-fill', '#0d6efd','#e7f0ff'],
        txt:  ['bi-file-earmark-text-fill', '#6c757d','#f1f3f5'],
        png:  ['bi-file-earmark-image-fill','#00A868','#e6f3ea'],
        jpg:  ['bi-file-earmark-image-fill','#00A868','#e6f3ea'],
        jpeg: ['bi-file-earmark-image-fill','#00A868','#e6f3ea'],
    };

    // Touch tracking
    titleInput.addEventListener('input',   function(){ touched.title    = true; });
    categorySel.addEventListener('change', function(){ touched.category = true; });
    dateInput.addEventListener('change',   function(){ touched.date     = true; });

    // ── Access dropdown ───────────────────────────────────────────────────
    accessTrigger.addEventListener('click', function(e) {
        e.stopPropagation();
        var isOpen = accessDropdown.classList.toggle('open');
        accessTrigger.setAttribute('aria-expanded', isOpen);
    });
    document.addEventListener('click', function() {
        accessDropdown.classList.remove('open');
    });
    accessDropdown.addEventListener('click', function(e){ e.stopPropagation(); });
    accessDropdown.querySelectorAll('.up-access-opt').forEach(function(opt) {
        opt.addEventListener('click', function() {
            var val   = opt.dataset.value;
            var label = opt.dataset.label;
            accessInput.value = val;
            accessLabelText.textContent = label;
            accessStatusText.innerHTML  = 'Access will be set to <strong>' + label + '</strong> when you upload.';
            accessDropdown.querySelectorAll('.up-access-opt').forEach(function(o) {
                o.classList.toggle('selected', o === opt);
                var chk = o.querySelector('.up-access-chk');
                if (chk) chk.classList.toggle('invisible', o !== opt);
            });
            accessDropdown.classList.remove('open');
        });
    });

    // ── File rendering ────────────────────────────────────────────────────
    function renderFiles(files) {
        fileList.innerHTML = '';
        var tmpl = document.getElementById('fileTileTemplate');
        files.forEach(function(file, idx) {
            var tile = tmpl.content.firstElementChild.cloneNode(true);
            var e  = ext(file.name);
            var ic = EXT_ICONS[e] || ['bi-file-earmark-fill','#00A868','#e6f3ea'];
            var ico = tile.querySelector('.up-file-ico');
            ico.innerHTML = '<i class="bi ' + ic[0] + '"></i>';
            ico.style.color = ic[1]; ico.style.background = ic[2];
            tile.querySelector('.up-file-name').textContent = file.name;
            tile.querySelector('.up-file-size').textContent = humanSize(file.size);
            tile.querySelector('.up-remove').addEventListener('click', function(e2){
                e2.stopPropagation(); removeAt(idx);
            });
            fileList.appendChild(tile);
        });
        var total = files.reduce(function(s,f){ return s+f.size; }, 0);
        fileSummary.textContent = files.length === 1
            ? humanSize(total)+' · '+(ext(files[0].name).toUpperCase()||'FILE')
            : files.length+' files · '+humanSize(total);
        filesCountText.textContent = files.length+' file'+(files.length!==1?'s':'')+' selected';
        zoneIdle.classList.add('d-none');
        zoneFile.classList.remove('d-none');
        zone.classList.add('filled');
        submitBtn.disabled = false;
    }

    function removeAt(idx) {
        var files = Array.from(input.files);
        files.splice(idx, 1);
        var dt = new DataTransfer();
        files.forEach(function(f){ dt.items.add(f); });
        input.files = dt.files;
        input.dispatchEvent(new Event('change'));
    }

    function resetZone() {
        seq++;
        if (abortCtrl) { abortCtrl.abort(); abortCtrl = null; }
        input.value = ''; document.getElementById('fileLastModified').value = '';
        fileList.innerHTML = ''; fileSummary.textContent = '';
        filesCountText.textContent = 'No files selected';
        zoneIdle.classList.remove('d-none');
        zoneFile.classList.add('d-none');
        zone.classList.remove('filled');
        analyzingLine.classList.remove('on');
        progress.classList.remove('on');
        detailsHintText.textContent = 'Pick a file first and P-ARCHIVE will fill these in for you.';
        document.querySelectorAll('.badge-ai').forEach(function(b){ b.classList.add('d-none'); });
        submitBtn.disabled = true;
        touched = { title: false, category: false, date: false };
    }

    // ── AI suggest ────────────────────────────────────────────────────────
    function applySuggestions(data) {
        var filled = [];
        if (data.title && !touched.title && !titleInput.value.trim()) {
            titleInput.value = data.title; filled.push('title');
            document.getElementById('badgeTitle').classList.remove('d-none');
        }
        if (data.category_id && !touched.category && !categorySel.value) {
            categorySel.value = String(data.category_id); filled.push('category');
            document.getElementById('badgeCategory').classList.remove('d-none');
        }
        if (data.document_date && !touched.date && !dateInput.value) {
            dateInput.value = data.document_date; filled.push('date');
            document.getElementById('badgeDate').classList.remove('d-none');
        }
        detailsHintText.textContent = filled.length
            ? 'Suggested from the document — click any field to edit.'
            : 'No suggestions found — fill in details manually if you like.';
    }

    function analyze(file) {
        if (file.size > MAX_BYTES) return;
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        var mySeq = ++seq;
        var fd = new FormData();
        fd.append('file', file);
        if (file.lastModified) fd.append('file_last_modified', String(file.lastModified));

        analyzingLine.classList.add('on');
        progress.classList.add('on');
        detailsHintText.textContent = 'Reading document and suggesting details…';

        fetch(suggestUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd, signal: abortCtrl.signal
        })
        .then(function(r){ return r.json().then(function(j){ return {ok:r.ok,body:j}; }); })
        .then(function(res) {
            if (mySeq !== seq) return;
            if (res.ok) applySuggestions(res.body);
            else detailsHintText.textContent = 'Could not analyze this file. Fill in details manually.';
        })
        .catch(function(){})
        .finally(function() {
            if (mySeq !== seq) return;
            analyzingLine.classList.remove('on');
            progress.classList.remove('on');
            abortCtrl = null;
        });
    }

    function syncFiles() {
        var files = Array.from(input.files);
        if (!files.length) { resetZone(); return; }
        renderFiles(files);
        document.querySelectorAll('.badge-ai').forEach(function(b){ b.classList.add('d-none'); });
        document.getElementById('fileLastModified').value = files.length===1&&files[0].lastModified ? String(files[0].lastModified) : '';
        if (files.length === 1) analyze(files[0]);
        else detailsHintText.textContent = 'Multiple files selected — category and access apply to all.';
    }

    // ── Zone interactions ─────────────────────────────────────────────────
    zone.addEventListener('click', function(e) {
        if (e.target.closest('.up-remove') || zone.classList.contains('filled')) return;
        input.click();
    });
    zone.addEventListener('keydown', function(e) {
        if ((e.key==='Enter'||e.key===' ')&&!zone.classList.contains('filled')){ e.preventDefault(); input.click(); }
    });
    ['dragenter','dragover'].forEach(function(ev){
        zone.addEventListener(ev, function(e){ e.preventDefault(); zone.classList.add('dragging'); });
    });
    ['dragleave','drop'].forEach(function(ev){
        zone.addEventListener(ev, function(e){ e.preventDefault(); zone.classList.remove('dragging'); });
    });
    zone.addEventListener('drop', function(e) {
        if (!e.dataTransfer.files.length) return;
        var dt = new DataTransfer();
        Array.from(input.files).forEach(function(f){ dt.items.add(f); });
        Array.from(e.dataTransfer.files).forEach(function(f){ dt.items.add(f); });
        input.files = dt.files;
        input.dispatchEvent(new Event('change'));
    });
    input.addEventListener('change', syncFiles);
    if (folderInput) {
        folderInput.addEventListener('change', function() {
            if (!folderInput.files.length) return;
            var dt = new DataTransfer();
            Array.from(folderInput.files).forEach(function(f){ dt.items.add(f); });
            input.files = dt.files;
            folderInput.value = '';
            input.dispatchEvent(new Event('change'));
        });
    }

    document.getElementById('uploadForm').addEventListener('submit', function(e) {
        if (!input.files.length) { e.preventDefault(); return; }
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width:.8rem;height:.8rem"></span>Uploading\u2026';
    });
})();
</script>
@endsection
