<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div>
    <h1 class="sf-card__title">Redefinir senha</h1>
    <div class="sf-card__subtitle">Informe seu email para receber o link de redefinição</div>

    @if (session('status'))
        <div class="sf-callout" role="status">{{ session('status') }}</div>
    @endif

    <form wire:submit="sendPasswordResetLink">
        <div class="sf-field">
            <label for="email" class="sf-label">Email</label>
            <input
                wire:model="email"
                id="email"
                type="email"
                name="email"
                class="form-control sf-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                autofocus
                required
            >
            @if ($errors->has('email'))
                <span class="invalid-feedback d-block">{{ $errors->first('email') }}</span>
            @endif
        </div>

        <button type="submit" class="btn btn-primary btn-block sf-primary-btn mt-3">Enviar link</button>
    </form>

    <div class="sf-divider">ou</div>
    <div class="text-center">
        <a href="{{ route('login') }}" wire:navigate class="sf-link">Voltar ao login</a>
    </div>
</div>
