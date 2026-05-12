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
        $settings = (array) (auth()->user()?->settings ?? []);
        $sidebarCollapsed = (bool) ($settings['sidebar_collapsed'] ?? false);
        $userTheme = (string) ($settings['theme'] ?? 'system');
    @endphp
    <body
        class="hold-transition sidebar-mini layout-fixed {{ $sidebarCollapsed ? 'sidebar-collapse' : '' }}"
        data-user-theme="{{ $userTheme }}"
        data-user-sidebar="{{ $sidebarCollapsed ? 'collapsed' : 'expanded' }}"
    >
        <div class="wrapper">
            <nav class="main-header navbar navbar-expand navbar-white navbar-light">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
                    </li>
                    <li class="nav-item d-none d-sm-inline-block">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                    </li>
                </ul>

                <form class="form-inline ml-3 d-none d-md-flex" method="GET" action="{{ route('crm.search') }}">
                    <div class="input-group input-group-sm">
                        <input class="form-control form-control-navbar" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar no CRM" aria-label="Buscar">
                        <div class="input-group-append">
                            <button class="btn btn-navbar" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>

                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-crm-dark-toggle role="button" aria-label="Alternar tema">
                            <i class="far fa-moon"></i>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link" data-toggle="dropdown" href="#">
                            <i class="far fa-user"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                            <span class="dropdown-item dropdown-header">{{ auth()->user()?->name }}</span>
                            <div class="dropdown-divider"></div>
                            <a href="{{ route('profile') }}" class="dropdown-item">
                                <i class="fas fa-id-badge mr-2"></i> Perfil
                            </a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Sair
                                </button>
                            </form>
                        </div>
                    </li>
                </ul>
            </nav>

            <aside class="main-sidebar sidebar-dark-primary elevation-4">
                <a href="{{ route('dashboard') }}" class="brand-link">
                    <span class="brand-text font-weight-semibold">{{ config('app.name', 'CRM') }}</span>
                </a>

                <div class="sidebar">
                    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                        <div class="image">
                            @if (auth()->user()?->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" class="img-circle elevation-2" alt="Avatar" style="width:34px;height:34px;object-fit:cover;">
                            @else
                                <div class="img-circle elevation-2 bg-primary d-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                                    <span class="text-white font-weight-bold">{{ mb_substr(auth()->user()?->name ?? 'U', 0, 1) }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="info">
                            <a href="{{ route('profile') }}" class="d-block">{{ auth()->user()?->name }}</a>
                        </div>
                    </div>

                    <nav class="mt-2">
                        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                            <li class="nav-item">
                                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-chart-pie"></i>
                                    <p>Visão geral</p>
                                </a>
                            </li>

                            <li class="nav-header">CRM</li>
                            <li class="nav-item">
                                <a href="{{ route('crm.accounts.index') }}" class="nav-link {{ request()->routeIs('crm.accounts.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-building"></i>
                                    <p>Contas</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('crm.contacts.index') }}" class="nav-link {{ request()->routeIs('crm.contacts.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-user-friends"></i>
                                    <p>Contatos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('crm.leads.index') }}" class="nav-link {{ request()->routeIs('crm.leads.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-user-tag"></i>
                                    <p>Leads</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('crm.opportunities.index') }}" class="nav-link {{ request()->routeIs('crm.opportunities.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-bullseye"></i>
                                    <p>Oportunidades</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('crm.activities.index') }}" class="nav-link {{ request()->routeIs('crm.activities.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-stream"></i>
                                    <p>Atividades</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('crm.tasks.index') }}" class="nav-link {{ request()->routeIs('crm.tasks.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-check-circle"></i>
                                    <p>Tarefas</p>
                                </a>
                            </li>

                            @if (auth()->user()?->can('users.manage') || auth()->user()?->can('custom_fields.manage'))
                                <li class="nav-header">Administração</li>
                                @can('users.manage')
                                    <li class="nav-item">
                                        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                            <i class="nav-icon fas fa-users-cog"></i>
                                            <p>Usuários</p>
                                        </a>
                                    </li>
                                @endcan
                                @can('custom_fields.manage')
                                    <li class="nav-item">
                                        <a href="{{ route('admin.custom-fields.index') }}" class="nav-link {{ request()->routeIs('admin.custom-fields.*') ? 'active' : '' }}">
                                            <i class="nav-icon fas fa-sliders-h"></i>
                                            <p>Campos personalizados</p>
                                        </a>
                                    </li>
                                @endcan
                            @endif
                        </ul>
                    </nav>
                </div>
            </aside>

            <div class="content-wrapper">
                @if (isset($header))
                    <div class="content-header">
                        <div class="container-fluid">
                            <div class="row mb-2">
                                <div class="col-sm-6">
                                    <div class="h4 m-0">{!! $header !!}</div>
                                </div>
                                @if (isset($breadcrumbs) && is_array($breadcrumbs) && count($breadcrumbs))
                                    <div class="col-sm-6">
                                        <ol class="breadcrumb float-sm-right mb-0">
                                            @foreach ($breadcrumbs as $crumb)
                                                @php
                                                    $label = $crumb['label'] ?? '';
                                                    $url = $crumb['url'] ?? null;
                                                @endphp
                                                @if ($url)
                                                    <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                                                @else
                                                    <li class="breadcrumb-item active">{{ $label }}</li>
                                                @endif
                                            @endforeach
                                        </ol>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <section class="content">
                    <div class="container-fluid py-2">
                        @if (session('status'))
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                {{ session('status') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <script>
                                document.addEventListener('DOMContentLoaded', () => {
                                    window.crmShowToast?.(@json(session('status')), 'info');
                                });
                            </script>
                        @endif

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <script>
                                document.addEventListener('DOMContentLoaded', () => {
                                    window.crmShowToast?.(@json(session('success')), 'success');
                                });
                            </script>
                        @endif

                        {{ $slot }}
                    </div>
                </section>
            </div>

            <footer class="main-footer">
                <strong>{{ config('app.name', 'CRM') }}</strong>
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
