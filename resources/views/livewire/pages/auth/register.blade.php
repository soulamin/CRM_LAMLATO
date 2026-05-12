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

<div class="card card-outline card-primary">
    <div class="card-header text-center">
        <a href="{{ url('/') }}" class="h1"><b>{{ config('app.name', 'CRM') }}</b></a>
    </div>
    <div class="card-body">
        <p class="login-box-msg">Criar uma nova conta</p>

        <form wire:submit="register">
            <div class="input-group mb-3">
                <input
                    wire:model="name"
                    id="name"
                    type="text"
                    name="name"
                    class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                    placeholder="Nome"
                    autocomplete="name"
                    autofocus
                    required
                >
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user"></span>
                    </div>
                </div>
                @if ($errors->has('name'))
                    <span class="invalid-feedback d-block">{{ $errors->first('name') }}</span>
                @endif
            </div>

            <div class="input-group mb-3">
                <input
                    wire:model="email"
                    id="email"
                    type="email"
                    name="email"
                    class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                    placeholder="Email"
                    autocomplete="username"
                    required
                >
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-envelope"></span>
                    </div>
                </div>
                @if ($errors->has('email'))
                    <span class="invalid-feedback d-block">{{ $errors->first('email') }}</span>
                @endif
            </div>

            <div class="input-group mb-3">
                <input
                    wire:model="password"
                    id="password"
                    type="password"
                    name="password"
                    class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}"
                    placeholder="Senha"
                    autocomplete="new-password"
                    required
                >
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-lock"></span>
                    </div>
                </div>
                @if ($errors->has('password'))
                    <span class="invalid-feedback d-block">{{ $errors->first('password') }}</span>
                @endif
            </div>

            <div class="input-group mb-3">
                <input
                    wire:model="password_confirmation"
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    class="form-control {{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}"
                    placeholder="Confirmar senha"
                    autocomplete="new-password"
                    required
                >
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-lock"></span>
                    </div>
                </div>
                @if ($errors->has('password_confirmation'))
                    <span class="invalid-feedback d-block">{{ $errors->first('password_confirmation') }}</span>
                @endif
            </div>

            <button type="submit" class="btn btn-primary btn-block">Criar conta</button>
        </form>

        <a href="{{ route('login') }}" wire:navigate class="text-center d-block mt-3">Já tenho conta</a>
    </div>
</div>
