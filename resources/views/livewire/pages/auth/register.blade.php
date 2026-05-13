<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $role = \Spatie\Permission\Models\Role::findOrCreate('vendedor', 'web');

            if (class_exists(\Spatie\Permission\Models\Permission::class)) {
                \Spatie\Permission\Models\Permission::query()->firstOrCreate([
                    'name' => 'crm.access',
                    'guard_name' => 'web',
                ]);
                $role->givePermissionTo('crm.access');
            }

            $user->assignRole('vendedor');
        }

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h1 class="sf-card__title">Criar conta</h1>
    <div class="sf-card__subtitle">Crie seu acesso para começar a usar o CRM</div>

    <form wire:submit="register">
        <div class="sf-field">
            <label for="name" class="sf-label">Nome</label>
            <input
                wire:model="name"
                id="name"
                type="text"
                name="name"
                class="form-control sf-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                autocomplete="name"
                autofocus
                required
            >
            @if ($errors->has('name'))
                <span class="invalid-feedback d-block">{{ $errors->first('name') }}</span>
            @endif
        </div>

        <div class="sf-field">
            <label for="email" class="sf-label">Email</label>
            <input
                wire:model="email"
                id="email"
                type="email"
                name="email"
                class="form-control sf-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                autocomplete="username"
                required
            >
            @if ($errors->has('email'))
                <span class="invalid-feedback d-block">{{ $errors->first('email') }}</span>
            @endif
        </div>

        <div class="sf-field">
            <label for="password" class="sf-label">Senha</label>
            <input
                wire:model="password"
                id="password"
                type="password"
                name="password"
                class="form-control sf-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
                autocomplete="new-password"
                required
            >
            @if ($errors->has('password'))
                <span class="invalid-feedback d-block">{{ $errors->first('password') }}</span>
            @endif
        </div>

        <div class="sf-field">
            <label for="password_confirmation" class="sf-label">Confirmar senha</label>
            <input
                wire:model="password_confirmation"
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                class="form-control sf-input {{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}"
                autocomplete="new-password"
                required
            >
            @if ($errors->has('password_confirmation'))
                <span class="invalid-feedback d-block">{{ $errors->first('password_confirmation') }}</span>
            @endif
        </div>

        <button type="submit" class="btn btn-primary btn-block sf-primary-btn mt-3">Criar conta</button>
    </form>

    <div class="sf-divider">ou</div>
    <div class="text-center">
        <a href="{{ route('login') }}" wire:navigate class="sf-link">Já tenho conta</a>
    </div>
</div>
