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

@vite('resources/css/pages/documents-create.css')

<div class="up-page">
<form id="uploadForm" method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
@csrf

{{-- Header --}}
<div class="d-flex align-items-start justify-content-between gap-3 mb-2">
    <div>
        <h1 class="p3-page-title up-page-title">Upload documents</h1>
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
        <div class="up-step-title">Document details <span class="text-muted fw-normal" style="font-size:var(--fs-table)">— all optional, all editable</span></div>
    </div>

    <div class="up-hint-strip" id="detailsHint">
        <i class="bi bi-info-circle" style="color:var(--brand);flex:0 0 auto"></i>
        <span id="detailsHintText" role="status" aria-live="polite">Pick a file first and P-ARCHIVE will fill these in for you.</span>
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
        <div class="up-files-count" id="filesCountText" role="status" aria-live="polite">No files selected</div>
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
        pdf:  ['bi-file-earmark-pdf-fill',  'var(--danger)','var(--danger-soft)'],
        docx: ['bi-file-earmark-word-fill', '#2b579a','var(--info-soft)'],
        doc:  ['bi-file-earmark-word-fill', '#2b579a','var(--info-soft)'],
        txt:  ['bi-file-earmark-text-fill', 'var(--ink-3)','var(--line-soft)'],
        png:  ['bi-file-earmark-image-fill','var(--brand)','var(--brand-soft)'],
        jpg:  ['bi-file-earmark-image-fill','var(--brand)','var(--brand-soft)'],
        jpeg: ['bi-file-earmark-image-fill','var(--brand)','var(--brand-soft)'],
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
            var ic = EXT_ICONS[e] || ['bi-file-earmark-fill','var(--brand)','var(--brand-soft)'];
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
