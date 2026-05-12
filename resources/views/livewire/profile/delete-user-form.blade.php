<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';
    public bool $confirming = false;

    public function confirm(): void
    {
        $this->confirming = true;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->confirming = false;
        $this->password = '';
        $this->resetValidation();
    }

    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="card card-outline card-danger">
    <div class="card-header border-0">
        <div class="font-weight-semibold text-danger">Excluir conta</div>
        <div class="text-muted small">Atenção: esta ação é permanente.</div>
    </div>
    <div class="card-body">
        <p class="text-muted">
            Ao excluir sua conta, todos os dados associados serão removidos permanentemente.
        </p>

        @if (! $confirming)
            <button type="button" class="btn btn-outline-danger" wire:click="confirm">
                Excluir minha conta
            </button>
        @else
            <form wire:submit="deleteUser">
                <div class="form-group">
                    <label for="del_password">Senha</label>
                    <input wire:model.defer="password" id="del_password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="d-flex" style="gap: .5rem;">
                    <button type="button" class="btn btn-outline-secondary" wire:click="cancel">Cancelar</button>
                    <button type="submit" class="btn btn-danger" wire:loading.attr="disabled">
                        <span wire:loading.remove>Confirmar exclusão</span>
                        <span wire:loading>Excluindo…</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
