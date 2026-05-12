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

<div class="card card-outline card-primary">
    <div class="card-header text-center">
        <a href="{{ url('/') }}" class="h1"><b>{{ config('app.name', 'CRM') }}</b></a>
    </div>
    <div class="card-body">
        <p class="login-box-msg">Entre para acessar o CRM</p>

        @if (session('status'))
            <div class="alert alert-info">{{ session('status') }}</div>
        @endif

        <form wire:submit="login">
            <div class="input-group mb-3">
                <input
                    wire:model="form.email"
                    id="email"
                    type="email"
                    name="email"
                    class="form-control {{ $errors->has('form.email') ? 'is-invalid' : '' }}"
                    placeholder="Email"
                    autocomplete="username"
                    autofocus
                    required
                >
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-envelope"></span>
                    </div>
                </div>
                @if ($errors->has('form.email'))
                    <span class="invalid-feedback d-block">{{ $errors->first('form.email') }}</span>
                @endif
            </div>

            <div class="input-group mb-3">
                <input
                    wire:model="form.password"
                    id="password"
                    type="password"
                    name="password"
                    class="form-control {{ $errors->has('form.password') ? 'is-invalid' : '' }}"
                    placeholder="Senha"
                    autocomplete="current-password"
                    required
                >
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-lock"></span>
                    </div>
                </div>
                @if ($errors->has('form.password'))
                    <span class="invalid-feedback d-block">{{ $errors->first('form.password') }}</span>
                @endif
            </div>

            <div class="row">
                <div class="col-8">
                    <div class="icheck-primary">
                        <input wire:model="form.remember" type="checkbox" id="remember" name="remember">
                        <label for="remember">Lembrar de mim</label>
                    </div>
                </div>
                <div class="col-4">
                    <button type="submit" class="btn btn-primary btn-block">Entrar</button>
                </div>
            </div>
        </form>

        <div class="mt-3">
            @if (Route::has('password.request'))
                <p class="mb-1">
                    <a href="{{ route('password.request') }}" wire:navigate>Esqueci minha senha</a>
                </p>
            @endif
            @if (Route::has('register'))
                <p class="mb-0">
                    <a href="{{ route('register') }}" wire:navigate class="text-center">Criar conta</a>
                </p>
            @endif
        </div>
    </div>
</div>
