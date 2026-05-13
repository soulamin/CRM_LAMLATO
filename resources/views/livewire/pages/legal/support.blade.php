<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
}; ?>

<div>
    <h1 class="sf-card__title">Suporte</h1>
    <div class="sf-card__subtitle">Precisa de ajuda para acessar sua conta?</div>

    <div class="sf-callout" role="note">
        Se você não consegue entrar, verifique usuário e senha. Para suporte, entre em contato com a equipe responsável.
    </div>

    <div class="sf-divider">ou</div>
    <div class="text-center">
        <a href="{{ route('login') }}" wire:navigate class="sf-link">Voltar ao login</a>
    </div>
</div>
