<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-sb-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Spellbound') }}</title>
    <script src="{{ asset('js/spellbound-theme.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/spellbound-auth.css') }}">
</head>
<body class="sb-auth">
    <x-spellbound-theme />
    <main class="sb-auth-main">
        <x-spellbound-brand />
        <section class="sb-auth-card">
            {{ $slot }}
        </section>
        <footer class="sb-auth-footer">Spellbound · Grimório de magias</footer>
    </main>
</body>
</html>
