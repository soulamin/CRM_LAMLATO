<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', __($status));

            return;
        }

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div>
    <h1 class="sf-card__title">Definir nova senha</h1>
    <div class="sf-card__subtitle">Escolha uma senha nova para sua conta</div>

    <form wire:submit="resetPassword">
        <div class="sf-field">
            <label for="email" class="sf-label">Email</label>
            <input
                wire:model="email"
                id="email"
                type="email"
                name="email"
                class="form-control sf-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                autocomplete="username"
                autofocus
                required
            >
            @if ($errors->has('email'))
                <span class="invalid-feedback d-block">{{ $errors->first('email') }}</span>
            @endif
        </div>

        <div class="sf-field">
            <label for="password" class="sf-label">Nova senha</label>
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

        <button type="submit" class="btn btn-primary btn-block sf-primary-btn mt-3">Redefinir senha</button>
    </form>
</div>
