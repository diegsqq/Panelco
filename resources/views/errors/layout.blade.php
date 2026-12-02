<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('code', 'Error') · P-ARCHIVE</title>
<link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"></head>
<body style="background:#f2f7f3;font-family:'Segoe UI',system-ui,sans-serif">
<div class="container py-5"><div class="row justify-content-center"><div class="col-md-6">
<div class="card p-5 text-center" style="border-radius:1rem;border:1px solid #d5e8db">
<img src="{{ asset('images/logo.png') }}" alt="PANELCO III" class="mb-3 align-self-center" style="height:72px;width:auto;object-fit:contain">
<h1 class="display-4 fw-bold" style="color:#00A868">@yield('code')</h1>
<p class="text-muted">@yield('message')</p>
<div class="d-flex justify-content-center gap-2 mt-2">
<button type="button" class="btn" style="background:#ffffff;color:#17201B;border:1px solid #DDE3DE" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/dashboard') }}')">Go back</button>
<a href="{{ url('/dashboard') }}" class="btn" style="background:#00764A;color:#fff;border:1px solid #00764A">Dashboard</a>
</div>
</div></div></div></div>
</body>
</html>



