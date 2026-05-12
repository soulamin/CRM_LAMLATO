<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                        <div class="mb-3 mb-md-0">
                            <div class="h4 mb-1">Contas</div>
                            <div class="text-muted">Empresas e organizações</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar contas…" style="min-width: 260px;">
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-plus mr-1"></i> Nova conta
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
                        <div class="skeleton mt-3" style="height: 14px; width: 95%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 92%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 90%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 88%;"></div>
                    </div>

                    <div wire:loading.remove>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Nome</th>
                                        <th class="d-none d-md-table-cell">Indústria</th>
                                        <th class="d-none d-md-table-cell">Telefone</th>
                                        <th class="text-right" style="width: 160px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($accounts as $account)
                                        <tr wire:key="acc-{{ $account->id }}">
                                            <td>
                                                <div class="font-weight-semibold">
                                                    <a href="{{ route('crm.accounts.show', $account) }}">{{ $account->name }}</a>
                                                </div>
                                                @if ($account->tags->isNotEmpty())
                                                    <div class="mt-1">
                                                        @foreach ($account->tags->take(4) as $tag)
                                                            <span class="badge badge-light text-uppercase mr-1">{{ $tag->name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if ($account->website)
                                                    <div class="small text-muted">{{ $account->website }}</div>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell">{{ $account->industry }}</td>
                                            <td class="d-none d-md-table-cell">{{ $account->phone }}</td>
                                            <td class="text-right">
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $account->id }})">
                                                    Editar
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    wire:click="delete({{ $account->id }})"
                                                    wire:confirm="Remover esta conta?"
                                                >
                                                    Remover
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Nenhuma conta encontrada.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3">
                            {{ $accounts->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar conta' : 'Nova conta' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-8">
                                    <label for="acc_name">Nome</label>
                                    <input id="acc_name" type="text" class="form-control @error('name') is-invalid @enderror" wire:model.defer="name" autofocus>
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="acc_phone">Telefone</label>
                                    <input id="acc_phone" type="text" class="form-control @error('phone') is-invalid @enderror" wire:model.defer="phone">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-8">
                                    <label for="acc_website">Website</label>
                                    <input id="acc_website" type="text" class="form-control @error('website') is-invalid @enderror" wire:model.defer="website" placeholder="https://">
                                    @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="acc_industry">Indústria</label>
                                    <input id="acc_industry" type="text" class="form-control @error('industry') is-invalid @enderror" wire:model.defer="industry">
                                    @error('industry') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="acc_city">Cidade</label>
                                    <input id="acc_city" type="text" class="form-control @error('city') is-invalid @enderror" wire:model.defer="city">
                                    @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="acc_state">Estado</label>
                                    <input id="acc_state" type="text" class="form-control @error('state') is-invalid @enderror" wire:model.defer="state">
                                    @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="acc_country">País</label>
                                    <input id="acc_country" type="text" class="form-control @error('country') is-invalid @enderror" wire:model.defer="country">
                                    @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="acc_street">Endereço</label>
                                <input id="acc_street" type="text" class="form-control @error('street') is-invalid @enderror" wire:model.defer="street">
                                @error('street') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-group">
                                <label for="acc_tags">Tags</label>
                                <input id="acc_tags" type="text" class="form-control @error('tags') is-invalid @enderror" wire:model.defer="tags" placeholder="Ex.: enterprise, renovação, vip">
                                @error('tags') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="text-muted small mt-1">Separe por vírgula.</div>
                            </div>

                            @if ($customFieldDefinitions->isNotEmpty())
                                <hr>
                                <div class="font-weight-semibold mb-2">Campos personalizados</div>

                                <div class="form-row">
                                    @foreach ($customFieldDefinitions as $def)
                                        <div class="form-group col-md-6">
                                            <label for="acc_cf_{{ $def->id }}">
                                                {{ $def->label }}
                                                @if ($def->required)
                                                    <span class="text-danger">*</span>
                                                @endif
                                            </label>

                                            @if ($def->type === 'boolean')
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="acc_cf_{{ $def->id }}" wire:model.defer="custom.{{ $def->id }}">
                                                    <label class="custom-control-label" for="acc_cf_{{ $def->id }}"> </label>
                                                </div>
                                            @elseif ($def->type === 'date')
                                                <input id="acc_cf_{{ $def->id }}" type="date" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'number')
                                                <input id="acc_cf_{{ $def->id }}" type="number" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'select')
                                                <select id="acc_cf_{{ $def->id }}" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                    <option value="">Selecione…</option>
                                                    @foreach ((array) ($def->options['values'] ?? []) as $opt)
                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input id="acc_cf_{{ $def->id }}" type="text" class="form-control" wire:model.defer="custom.{{ $def->id }}">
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
