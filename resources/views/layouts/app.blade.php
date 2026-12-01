<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-sb-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Spellbound') }}</title>
    <script src="{{ asset('js/spellbound-theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/spellbound-auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/spellbound-app.css') }}?v=1018">
</head>
<body class="sb-app">
    <div class="sb-shell">
        @include('layouts.navigation')
        <div class="sb-workspace">
            @isset($header)
                <header class="sb-container sb-page-header">{{ $header }}</header>
            @endisset
            <main class="sb-container sb-content">{{ $slot }}</main>
        </div>
    </div>
</body>
</html>
