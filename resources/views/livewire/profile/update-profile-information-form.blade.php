<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use Livewire\Volt\Component;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $avatar = null;

    public string $theme = 'system';
    public bool $sidebar_collapsed = false;
    public string $locale = 'pt_BR';

    public function mount(): void
    {
        $user = Auth::user();
        $settings = (array) ($user->settings ?? []);

        $this->name = $user->name;
        $this->email = $user->email;
        $this->theme = (string) ($settings['theme'] ?? 'system');
        $this->sidebar_collapsed = (bool) ($settings['sidebar_collapsed'] ?? false);
        $this->locale = (string) ($settings['locale'] ?? 'pt_BR');
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'theme' => ['required', 'string', Rule::in(['system', 'light', 'dark'])],
            'sidebar_collapsed' => ['boolean'],
            'locale' => ['required', 'string', Rule::in(['pt_BR', 'en'])],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($validated['avatar'] ?? null) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $user->avatar_path = $this->avatar->store('avatars', 'public');
        }

        $user->settings = array_merge((array) ($user->settings ?? []), [
            'theme' => $validated['theme'],
            'sidebar_collapsed' => (bool) $validated['sidebar_collapsed'],
            'locale' => $validated['locale'],
        ]);

        $user->save();

        $this->avatar = null;
        session()->flash('success', 'Perfil atualizado.');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<div class="card">
    <div class="card-header border-0">
        <div class="font-weight-semibold">Informações do perfil</div>
        <div class="text-muted small">Avatar, preferências e dados de acesso</div>
    </div>
    <div class="card-body">
        @if (session('status') === 'verification-link-sent')
            <div class="alert alert-success">Um novo link de verificação foi enviado.</div>
        @endif

        <form wire:submit="updateProfileInformation">
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Avatar</label>
                    <div class="d-flex align-items-center" style="gap: .75rem;">
                        @if ($avatar)
                            <img src="{{ $avatar->temporaryUrl() }}" alt="Avatar" class="img-circle elevation-1" style="width:64px;height:64px;object-fit:cover;">
                        @elseif (auth()->user()?->avatar_url)
                            <img src="{{ auth()->user()->avatar_url }}" alt="Avatar" class="img-circle elevation-1" style="width:64px;height:64px;object-fit:cover;">
                        @else
                            <div class="img-circle elevation-1 bg-primary d-flex align-items-center justify-content-center" style="width:64px;height:64px;">
                                <span class="text-white font-weight-bold" style="font-size: 22px;">{{ mb_substr(auth()->user()?->name ?? 'U', 0, 1) }}</span>
                            </div>
                        @endif
                        <div class="flex-grow-1">
                            <input type="file" class="form-control-file @error('avatar') is-invalid @enderror" wire:model="avatar" accept="image/*">
                            @error('avatar') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <div class="text-muted small mt-1">PNG/JPG até 2MB.</div>
                        </div>
                    </div>
                </div>

                <div class="form-group col-md-4">
                    <label for="profile_theme">Tema</label>
                    <select id="profile_theme" class="form-control @error('theme') is-invalid @enderror" wire:model.defer="theme">
                        <option value="system">Sistema</option>
                        <option value="light">Claro</option>
                        <option value="dark">Escuro</option>
                    </select>
                    @error('theme') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group col-md-4">
                    <label for="profile_locale">Idioma</label>
                    <select id="profile_locale" class="form-control @error('locale') is-invalid @enderror" wire:model.defer="locale">
                        <option value="pt_BR">Português (BR)</option>
                        <option value="en">English</option>
                    </select>
                    @error('locale') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="sidebar_collapsed" wire:model.defer="sidebar_collapsed">
                    <label class="custom-control-label" for="sidebar_collapsed">Sidebar recolhida por padrão</label>
                </div>
            </div>

            <hr>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="profile_name">Nome</label>
                    <input wire:model.defer="name" id="profile_name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" autocomplete="name" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group col-md-6">
                    <label for="profile_email">Email</label>
                    <input wire:model.defer="email" id="profile_email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                        <div class="mt-2">
                            <div class="text-muted small">Seu email ainda não foi verificado.</div>
                            <button type="button" class="btn btn-link p-0" wire:click.prevent="sendVerification">Reenviar verificação</button>
                        </div>
                    @endif
                </div>
            </div>

            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove>Salvar</span>
                <span wire:loading>Salvando…</span>
            </button>
        </form>
    </div>
</div>
