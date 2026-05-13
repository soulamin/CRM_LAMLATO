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
    <h1 class="sf-card__title">Fazer login</h1>
    <div class="sf-card__subtitle">Acesse sua conta para continuar</div>

    @if (session('status'))
        <div class="sf-callout" role="status">{{ session('status') }}</div>
    @endif

    <div class="sf-callout" role="note">
        <div class="sf-callout__title">Credenciais de teste</div>
        <div>Usuário: <strong>admin@crm.local</strong></div>
        <div>Senha: <strong>password</strong></div>
    </div>

    <form wire:submit="login">
        <div class="sf-field">
            <label for="email" class="sf-label">Usuário</label>
            <input
                wire:model="form.email"
                id="email"
                type="email"
                name="email"
                class="form-control sf-input {{ $errors->has('form.email') ? 'is-invalid' : '' }}"
                placeholder="admin@crm.local"
                autocomplete="username"
                autofocus
                required
            >
            @if ($errors->has('form.email'))
                <span class="invalid-feedback d-block">{{ $errors->first('form.email') }}</span>
            @endif
        </div>

        <div class="sf-field">
            <label for="password" class="sf-label">Senha</label>
            <input
                wire:model="form.password"
                id="password"
                type="password"
                name="password"
                class="form-control sf-input {{ $errors->has('form.password') ? 'is-invalid' : '' }}"
                placeholder="password"
                autocomplete="current-password"
                required
            >
            @if ($errors->has('form.password'))
                <span class="invalid-feedback d-block">{{ $errors->first('form.password') }}</span>
            @endif
        </div>

        <div class="sf-actions">
            <div class="icheck-primary mb-0">
                <input wire:model="form.remember" type="checkbox" id="remember" name="remember">
                <label for="remember">Lembrar de mim</label>
            </div>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" wire:navigate class="sf-link">Esqueci minha senha</a>
            @endif
        </div>

        <button type="submit" class="btn btn-primary btn-block sf-primary-btn mt-3">Entrar</button>
    </form>

    @if (Route::has('register'))
        <div class="sf-divider">ou</div>
        <div class="text-center">
            <a href="{{ route('register') }}" wire:navigate class="sf-link">Criar conta</a>
        </div>
    @endif
</div>
