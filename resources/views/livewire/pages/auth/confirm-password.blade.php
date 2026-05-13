<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h1 class="sf-card__title">Confirmar senha</h1>
    <div class="sf-card__subtitle">Confirme sua senha para continuar</div>

    <form wire:submit="confirmPassword">
        <div class="sf-field">
            <label for="password" class="sf-label">Senha</label>
            <input
                wire:model="password"
                id="password"
                type="password"
                name="password"
                class="form-control sf-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
                autocomplete="current-password"
                required
                autofocus
            >
            @if ($errors->has('password'))
                <span class="invalid-feedback d-block">{{ $errors->first('password') }}</span>
            @endif
        </div>

        <button type="submit" class="btn btn-primary btn-block sf-primary-btn mt-3">Confirmar</button>
    </form>
</div>
