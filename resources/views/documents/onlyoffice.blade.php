@extends('layouts.app')

@section('body-class', 'p3-no-scroll')
@section('full-screen', true)
@section('full-screen-col', 'col-12')

@section('content')
@unless($readOnly)
<a href="{{ route('documents.preview', $document) }}"
   class="p3-editor-back"
   title="Back to preview"
   aria-label="Back to preview"><span class="p3-editor-back-inner"><i class="bi bi-arrow-left"></i><span>Back</span></span></a>
<style>
    body > div.container-fluid.p-0 > div > div.p-0.d-flex.flex-column.col-12 > a.p3-editor-back > span.p3-editor-back-inner {
        position:fixed;
        top:2.25rem;
        left:.75rem !important;
        right:auto !important;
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
    body > div.container-fluid.p-0 > div > div.p-0.d-flex.flex-column.col-12 > a.p3-editor-back:hover > span.p3-editor-back-inner { background:#00743F; border-color:#00743F; color:#fff; }
    [data-theme="dark"] body > div.container-fluid.p-0 > div > div.p-0.d-flex.flex-column.col-12 > a.p3-editor-back > span.p3-editor-back-inner { background:#00A868; border-color:#00A868; color:#fff; }
    [data-theme="dark"] body > div.container-fluid.p-0 > div > div.p-0.d-flex.flex-column.col-12 > a.p3-editor-back:hover > span.p3-editor-back-inner { background:#00743F; border-color:#00743F; }
    @media (max-width:575.98px) { body > div.container-fluid.p-0 > div > div.p-0.d-flex.flex-column.col-12 > a.p3-editor-back > span.p3-editor-back-inner > span { display:none; } }
</style>
@endunless

<div style="display:flex;flex-direction:column;height:100vh;overflow:hidden;background:#f5f5f5">
    <div style="flex:1 1 auto;min-height:0;width:100%">
        <div id="onlyofficeEditor"></div>
    </div>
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
