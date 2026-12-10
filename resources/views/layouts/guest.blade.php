<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <title>@yield('title', 'Login') — SIAP-AK1 Disnakertrans Kotabaru</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="{{ asset('vendor/tailwindcss-browser.js') }}"></script>
        <script defer src="{{ asset('vendor/alpine.min.js') }}"></script>
        <style>[x-cloak]{display:none!important;} body{font-family:'Plus Jakarta Sans','Segoe UI',Inter,ui-sans-serif,system-ui,-apple-system,sans-serif;}</style>
    @endif
</head>
<body class="h-full antialiased text-slate-800">
    @yield('content')
</body>
</html>
