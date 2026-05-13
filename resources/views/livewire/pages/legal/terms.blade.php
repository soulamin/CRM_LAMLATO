<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
}; ?>

<div>
    <h1 class="sf-card__title">Termos</h1>
    <div class="sf-card__subtitle">Condições de uso do {{ config('app.name', 'CRM') }}</div>

    <div class="sf-callout" role="note">
        Esta página é um placeholder. Substitua pelo texto oficial de termos de uso da sua empresa.
    </div>

    <div class="sf-divider">ou</div>
    <div class="text-center">
        <a href="{{ route('login') }}" wire:navigate class="sf-link">Voltar ao login</a>
    </div>
</div>
