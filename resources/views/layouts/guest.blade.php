<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="sf-auth">
        <main class="sf-auth__main" role="main">
            <a href="{{ url('/') }}" class="sf-auth__brand">
                <span class="sf-brand__mark" aria-hidden="true">{{ mb_substr(config('app.name', 'CRM'), 0, 1) }}</span>
                <span class="sf-brand__name">{{ config('app.name', 'CRM') }}</span>
            </a>

            <div class="sf-auth__card">
                {{ $slot }}
            </div>

            <footer class="sf-auth__footer">
                <div class="sf-auth__footer-links">
                    <a href="{{ url('/') }}">Início</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('privacy') }}">Privacidade</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('terms') }}">Termos</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('support') }}">Suporte</a>
                </div>
                <div class="sf-auth__footer-copy">© {{ now()->year }} {{ config('app.name', 'CRM') }}</div>
            </footer>
        </main>

        @livewireScripts
    </body>
</html>
