<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="text-center mb-4">
        <a href="{{ url('/') }}" class="d-inline-flex align-items-center" style="gap: .6rem; color: inherit; text-decoration: none;">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white" style="width: 44px; height: 44px; border-radius: 999px; font-weight: 800;">
                {{ mb_substr(config('app.name', 'CRM'), 0, 1) }}
            </span>
            <span class="h4 mb-0 font-weight-bold">{{ config('app.name', 'CRM') }}</span>
        </a>
        <div class="text-muted mt-2">Acesse sua conta para continuar</div>
    </div>

    <div class="alert alert-light border" role="alert">
        <div class="font-weight-semibold mb-1">Credenciais de teste</div>
        <div class="small">Usuário: <span class="font-weight-semibold">admin@crm.local</span></div>
        <div class="small">Senha: <span class="font-weight-semibold">password</span></div>
    </div>

    @if (session('status'))
        <div class="alert alert-info">{{ session('status') }}</div>
    @endif

    <form wire:submit="login">
        <div class="form-group">
            <label for="email" class="small text-muted">Usuário</label>
            <input
                wire:model="form.email"
                id="email"
                type="email"
                name="email"
                class="form-control {{ $errors->has('form.email') ? 'is-invalid' : '' }}"
                placeholder="admin@crm.local"
                autocomplete="username"
                autofocus
                required
            >
            @if ($errors->has('form.email'))
                <span class="invalid-feedback d-block">{{ $errors->first('form.email') }}</span>
            @endif
        </div>

        <div class="form-group">
            <label for="password" class="small text-muted">Senha</label>
            <input
                wire:model="form.password"
                id="password"
                type="password"
                name="password"
                class="form-control {{ $errors->has('form.password') ? 'is-invalid' : '' }}"
                placeholder="password"
                autocomplete="current-password"
                required
            >
            @if ($errors->has('form.password'))
                <span class="invalid-feedback d-block">{{ $errors->first('form.password') }}</span>
            @endif
        </div>

        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="icheck-primary mb-0">
                <input wire:model="form.remember" type="checkbox" id="remember" name="remember">
                <label for="remember">Lembrar de mim</label>
            </div>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" wire:navigate class="small">Esqueci minha senha</a>
            @endif
        </div>

        <button type="submit" class="btn btn-primary btn-block">Entrar</button>
    </form>

    @if (Route::has('register'))
        <div class="text-center mt-3">
            <a href="{{ route('register') }}" wire:navigate class="small">Não tem conta? Criar conta</a>
        </div>
    @endif
</div>
