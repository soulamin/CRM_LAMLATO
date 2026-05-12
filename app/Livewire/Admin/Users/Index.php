<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $email = '';
    public ?string $password = null;
    public string $role = 'vendedor';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->editingId = $user->id;
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->password = null;
        $this->role = (string) ($user->getRoleNames()->first() ?? 'vendedor');
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $roles = $this->roles();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->editingId),
            ],
            'role' => ['required', 'string', Rule::in($roles->pluck('name')->all())],
        ];

        if ($this->editingId) {
            if ($this->password) {
                $rules['password'] = ['string', 'min:8'];
            }
        } else {
            $rules['password'] = ['required', 'string', 'min:8'];
        }

        $validated = $this->validate($rules);

        $user = $this->editingId
            ? User::query()->findOrFail($this->editingId)
            : new User();

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (! $this->editingId || ($validated['password'] ?? null)) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $user->syncRoles([$validated['role']]);

        session()->flash('success', $this->editingId ? 'Usuário atualizado.' : 'Usuário criado.');
        $this->closeModal();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);

        if ($id === auth()->id()) {
            session()->flash('status', 'Você não pode remover seu próprio usuário.');
            return;
        }

        User::query()->findOrFail($id)->delete();
        session()->flash('success', 'Usuário removido.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->password = null;
        $this->role = 'vendedor';
        $this->resetValidation();
    }

    private function roles()
    {
        return Role::query()->where('guard_name', 'web')->orderBy('name')->get(['name']);
    }

    public function render()
    {
        $query = User::query()->orderBy('name');

        $q = trim($this->q);
        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)->orWhere('email', 'like', $like);
            });
        }

        return view('livewire.admin.users.index', [
            'users' => $query->paginate(12),
            'roles' => $this->roles(),
        ])->layoutData(['header' => 'Usuários']);
    }
}
