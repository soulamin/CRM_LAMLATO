<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                        <div class="mb-3 mb-md-0">
                            <div class="h4 mb-1">Contatos</div>
                            <div class="text-muted">Pessoas e relacionamentos</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar contatos…" style="min-width: 260px;">
                            <select wire:model.live="accountFilter" class="form-control" style="min-width: 210px;">
                                <option value="">Todas as contas</option>
                                @foreach ($accountsForSelect as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-plus mr-1"></i> Novo contato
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
                        <div class="skeleton" style="height: 18px; width: 160px;"></div>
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
                                        <th>Contato</th>
                                        <th class="d-none d-md-table-cell">Conta</th>
                                        <th class="d-none d-md-table-cell">Telefone</th>
                                        <th class="text-right" style="width: 160px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($contacts as $contact)
                                        <tr wire:key="ct-{{ $contact->id }}">
                                            <td>
                                                <a href="{{ route('crm.contacts.show', ['contact' => $contact->id]) }}" class="font-weight-semibold text-dark">
                                                    {{ $contact->display_name }}
                                                </a>
                                                @if ($contact->email)
                                                    <div class="small text-muted">{{ $contact->email }}</div>
                                                @endif
                                                @if ($contact->tags->isNotEmpty())
                                                    <div class="mt-1">
                                                        @foreach ($contact->tags->take(4) as $tag)
                                                            <span class="badge badge-light text-uppercase mr-1">{{ $tag->name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell">{{ $contact->account?->name }}</td>
                                            <td class="d-none d-md-table-cell">{{ $contact->phone }}</td>
                                            <td class="text-right">
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $contact->id }})">
                                                    Editar
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    wire:click="delete({{ $contact->id }})"
                                                    wire:confirm="Remover este contato?"
                                                >
                                                    Remover
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Nenhum contato encontrado.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3">
                            {{ $contacts->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar contato' : 'Novo contato' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="ct_first">Nome</label>
                                    <input id="ct_first" type="text" class="form-control @error('first_name') is-invalid @enderror" wire:model.defer="first_name">
                                    @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="ct_last">Sobrenome</label>
                                    <input id="ct_last" type="text" class="form-control @error('last_name') is-invalid @enderror" wire:model.defer="last_name">
                                    @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="ct_email">Email</label>
                                    <input id="ct_email" type="email" class="form-control @error('email') is-invalid @enderror" wire:model.defer="email">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="ct_phone">Telefone</label>
                                    <input id="ct_phone" type="text" class="form-control @error('phone') is-invalid @enderror" wire:model.defer="phone">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="ct_account">Conta</label>
                                    <select id="ct_account" class="form-control @error('account_id') is-invalid @enderror" wire:model.defer="account_id">
                                        <option value="">Sem conta</option>
                                        @foreach ($accountsForSelect as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="ct_title">Cargo</label>
                                    <input id="ct_title" type="text" class="form-control @error('title') is-invalid @enderror" wire:model.defer="title">
                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="ct_tags">Tags</label>
                                <input id="ct_tags" type="text" class="form-control @error('tags') is-invalid @enderror" wire:model.defer="tags" placeholder="Ex.: decisor, financeiro, influenciador">
                                @error('tags') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="text-muted small mt-1">Separe por vírgula.</div>
                            </div>

                            @if ($customFieldDefinitions->isNotEmpty())
                                <hr>
                                <div class="font-weight-semibold mb-2">Campos personalizados</div>

                                <div class="form-row">
                                    @foreach ($customFieldDefinitions as $def)
                                        <div class="form-group col-md-6">
                                            <label for="ct_cf_{{ $def->id }}">
                                                {{ $def->label }}
                                                @if ($def->required)
                                                    <span class="text-danger">*</span>
                                                @endif
                                            </label>

                                            @if ($def->type === 'boolean')
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="ct_cf_{{ $def->id }}" wire:model.defer="custom.{{ $def->id }}">
                                                    <label class="custom-control-label" for="ct_cf_{{ $def->id }}"> </label>
                                                </div>
                                            @elseif ($def->type === 'date')
                                                <input id="ct_cf_{{ $def->id }}" type="date" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'number')
                                                <input id="ct_cf_{{ $def->id }}" type="number" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'select')
                                                <select id="ct_cf_{{ $def->id }}" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                    <option value="">Selecione…</option>
                                                    @foreach ((array) ($def->options['values'] ?? []) as $opt)
                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input id="ct_cf_{{ $def->id }}" type="text" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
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
