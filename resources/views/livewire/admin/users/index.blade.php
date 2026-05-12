<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">Usuários</div>
                            <div class="text-muted">Admin, Gerente e Vendedor</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar usuários…" style="min-width: 260px;">
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-user-plus mr-1"></i> Novo usuário
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body p-0">
                    <div wire:loading.delay class="p-3">
                        <div class="skeleton" style="height: 18px; width: 180px;"></div>
                        <div class="skeleton mt-3" style="height: 14px; width: 92%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 90%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 88%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 86%;"></div>
                    </div>

                    <div wire:loading.remove>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Usuário</th>
                                        <th class="d-none d-md-table-cell">Role</th>
                                        <th class="d-none d-md-table-cell">Verificado</th>
                                        <th class="text-right" style="width: 170px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($users as $user)
                                        <tr wire:key="usr-{{ $user->id }}">
                                            <td>
                                                <div class="d-flex align-items-center" style="gap: .75rem;">
                                                    @if ($user->avatar_url)
                                                        <img src="{{ $user->avatar_url }}" alt="avatar" class="img-circle elevation-1" style="width:36px;height:36px;object-fit:cover;">
                                                    @else
                                                        <div class="img-circle elevation-1 bg-primary d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                                                            <span class="text-white font-weight-bold">{{ mb_substr($user->name, 0, 1) }}</span>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <div class="font-weight-semibold">{{ $user->name }}</div>
                                                        <div class="small text-muted">{{ $user->email }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="d-none d-md-table-cell">
                                                <span class="badge badge-light text-uppercase">{{ $user->getRoleNames()->first() ?? '-' }}</span>
                                            </td>
                                            <td class="d-none d-md-table-cell">
                                                @if ($user->email_verified_at)
                                                    <span class="text-success">Sim</span>
                                                @else
                                                    <span class="text-muted">Não</span>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $user->id }})">Editar</button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $user->id }})" wire:confirm="Remover este usuário?">Remover</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Nenhum usuário encontrado.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3">
                            {{ $users->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($showModal)
        <div class="modal fade show" style="display: block;" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editingId ? 'Editar usuário' : 'Novo usuário' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="u_name">Nome</label>
                                    <input id="u_name" type="text" class="form-control @error('name') is-invalid @enderror" wire:model.defer="name" autofocus>
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="u_email">Email</label>
                                    <input id="u_email" type="email" class="form-control @error('email') is-invalid @enderror" wire:model.defer="email">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="u_role">Role</label>
                                    <select id="u_role" class="form-control @error('role') is-invalid @enderror" wire:model.defer="role">
                                        @foreach ($roles as $r)
                                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="u_password">{{ $editingId ? 'Nova senha (opcional)' : 'Senha' }}</label>
                                    <input id="u_password" type="password" class="form-control @error('password') is-invalid @enderror" wire:model.defer="password" autocomplete="new-password">
                                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    @if (! $editingId)
                                        <div class="text-muted small mt-1">Mínimo: 8 caracteres</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" wire:click="closeModal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove>Salvar</span>
                                <span wire:loading>Salvando…</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
