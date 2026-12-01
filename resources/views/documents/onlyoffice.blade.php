@extends('layouts.app')

@section('body-class', 'p3-no-scroll')
@section('full-screen', true)
@section('full-screen-col', 'col-12')

@section('content')
<div style="display:flex;flex-direction:column;height:100vh;overflow:hidden;background:#f5f5f5">
    <div style="flex:1 1 auto;min-height:0;width:100%">
        <div id="onlyofficeEditor"></div>
    </div>

    @unless($readOnly)
    <a href="{{ route('documents.preview', $document) }}"
       class="p3-editor-back"
       title="Back to preview"
       aria-label="Back to preview">
        <i class="bi bi-arrow-left"></i><span>Back</span>
    </a>
    <style>
        .p3-editor-back {
            position:fixed;
            bottom:2.25rem;
            left:.75rem;
            z-index:2147483000;
            display:inline-flex;
            align-items:center;
            gap:.4rem;
            padding:.55rem .9rem;
            border:1px solid #00A868;
            border-radius:.65rem;
            background:#00A868;
            color:#fff;
            font-size:.82rem;
            font-weight:700;
            text-decoration:none;
            white-space:nowrap;
            box-shadow:0 .35rem 1rem rgba(0,80,40,.28);
        }
        .p3-editor-back:hover { background:#00743F; border-color:#00743F; color:#fff; }
        [data-theme="dark"] .p3-editor-back { background:#00A868; border-color:#00A868; color:#fff; }
        [data-theme="dark"] .p3-editor-back:hover { background:#00743F; border-color:#00743F; }
        @media (max-width:575.98px) { .p3-editor-back span { display:none; } }
    </style>
    @endunless
</div>

<script src="{{ $editorScript }}"></script>
<script>
(function () {
    var target = document.getElementById('onlyofficeEditor');
    if (typeof DocsAPI === 'undefined') {
        target.innerHTML = '<div style="padding:2rem;text-align:center;color:#b00">OnlyOffice Document Server is not reachable. Start it with <code>docker compose -f docker-compose.onlyoffice.yml up -d</code>.</div>';
        return;
    }
    var config = @json($config);
    config.token = @json($configToken);
    new DocsAPI.DocEditor('onlyofficeEditor', config);
})();
</script>
@endsection
