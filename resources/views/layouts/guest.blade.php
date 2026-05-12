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
    @php
        $routeName = optional(request()->route())->getName();
        $isRegister = $routeName === 'register';
        $bodyClass = $isRegister ? 'register-page' : 'login-page';
        $boxClass = $isRegister ? 'register-box' : 'login-box';
    @endphp
    <body class="hold-transition {{ $bodyClass }} {{ $routeName === 'login' ? 'auth-split-body' : '' }}">
        @if ($routeName === 'login')
            <div class="auth-split">
                <div class="auth-split__left">
                    <div class="auth-left-inner">
                        {{ $slot }}
                    </div>
                </div>
                <div class="auth-split__right">
                    <div class="auth-split__right-inner">
                        <div class="auth-hero__title">Aumente suas vendas com produtividade.</div>
                        <div class="auth-hero__subtitle">Centralize contas, contatos, oportunidades, tarefas e interações em um só lugar.</div>
                        <div class="auth-hero__card">
                            <div class="auth-hero__card-top">
                                <div class="auth-hero__badge">Tour guiado</div>
                                <div class="auth-hero__cta">Começar</div>
                            </div>
                            <div class="auth-hero__mock">
                                <div class="auth-hero__mock-bar"></div>
                                <div class="auth-hero__mock-row"></div>
                                <div class="auth-hero__mock-row"></div>
                                <div class="auth-hero__mock-row"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="{{ $boxClass }}">
                {{ $slot }}
            </div>
        @endif

        @livewireScripts
    </body>
</html>
