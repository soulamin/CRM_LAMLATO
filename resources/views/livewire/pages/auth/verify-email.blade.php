<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <h1 class="sf-card__title">Verificar email</h1>
    <div class="sf-card__subtitle">Confirme seu email para liberar o acesso completo</div>

    <div class="sf-callout" role="note">
        Enviamos um link de verificação para seu email. Se não recebeu, você pode reenviar.
    </div>

    @if (session('status') === 'verification-link-sent')
        <div class="sf-callout" role="status">Um novo link de verificação foi enviado.</div>
    @endif

    <button type="button" class="btn btn-primary btn-block sf-primary-btn mt-3" wire:click="sendVerification">
        Reenviar verificação
    </button>

    <button type="button" class="btn btn-outline-danger btn-block mt-2" wire:click="logout">
        Sair
    </button>
</div>
