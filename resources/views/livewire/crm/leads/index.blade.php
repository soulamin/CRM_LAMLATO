<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">Leads</div>
                            <div class="text-muted">Novos potenciais clientes</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar leads…" style="min-width: 260px;">
                            <select wire:model.live="status" class="form-control" style="min-width: 210px;">
                                <option value="">Todos os status</option>
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <a href="{{ route('crm.leads.kanban') }}" class="btn btn-light">
                                <i class="fas fa-columns mr-1"></i> Kanban
                            </a>
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-plus mr-1"></i> Novo lead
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
                                        <th>Lead</th>
                                        <th class="d-none d-md-table-cell">Empresa</th>
                                        <th class="d-none d-lg-table-cell">Score</th>
                                        <th class="d-none d-md-table-cell">Status</th>
                                        <th class="text-right" style="width: 160px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($leads as $lead)
                                        <tr wire:key="ld-{{ $lead->id }}">
                                            <td>
                                                <div class="d-flex align-items-center justify-content-between" style="gap: .75rem;">
                                                    <a href="{{ route('crm.leads.show', ['lead' => $lead->id]) }}" class="font-weight-semibold text-dark">
                                                        {{ $lead->display_name }}
                                                    </a>
                                                    @if ($lead->tags->isNotEmpty())
                                                        <div class="d-none d-md-flex" style="gap: .35rem; flex-wrap: wrap; justify-content: flex-end;">
                                                            @foreach ($lead->tags->take(3) as $tag)
                                                                <span class="badge badge-light text-uppercase">{{ $tag->name }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="small text-muted">{{ $lead->email }} {{ $lead->phone ? '· '.$lead->phone : '' }}</div>
                                            </td>
                                            <td class="d-none d-md-table-cell">{{ $lead->account?->name ?? $lead->company }}</td>
                                            <td class="d-none d-lg-table-cell">
                                                <span class="badge badge-light">{{ $lead->score }}/100</span>
                                            </td>
                                            <td class="d-none d-md-table-cell">
                                                <span class="badge badge-light text-uppercase">{{ $statuses[$lead->status] ?? $lead->status }}</span>
                                            </td>
                                            <td class="text-right">
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $lead->id }})">
                                                    Editar
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    wire:click="delete({{ $lead->id }})"
                                                    wire:confirm="Remover este lead?"
                                                >
                                                    Remover
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Nenhum lead encontrado.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3">
                            {{ $leads->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar lead' : 'Novo lead' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="ld_first">Nome</label>
                                    <input id="ld_first" type="text" class="form-control @error('first_name') is-invalid @enderror" wire:model.defer="first_name">
                                    @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="ld_last">Sobrenome</label>
                                    <input id="ld_last" type="text" class="form-control @error('last_name') is-invalid @enderror" wire:model.defer="last_name">
                                    @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="ld_email">Email</label>
                                    <input id="ld_email" type="email" class="form-control @error('email') is-invalid @enderror" wire:model.defer="email">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="ld_phone">Telefone</label>
                                    <input id="ld_phone" type="text" class="form-control @error('phone') is-invalid @enderror" wire:model.defer="phone">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-5">
                                    <label for="ld_company">Empresa</label>
                                    <input id="ld_company" type="text" class="form-control @error('company') is-invalid @enderror" wire:model.defer="company">
                                    @error('company') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-7">
                                    <label for="ld_account">Associar à empresa</label>
                                    <select id="ld_account" class="form-control @error('account_id') is-invalid @enderror" wire:model.defer="account_id">
                                        <option value="">Nenhuma</option>
                                        @foreach ($accountsForSelect as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="text-muted small mt-1">Opcional. Se preenchido, a conversão reutiliza esta empresa.</div>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label for="ld_source">Origem</label>
                                    <input id="ld_source" type="text" class="form-control @error('source') is-invalid @enderror" wire:model.defer="source">
                                    @error('source') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="ld_status">Status</label>
                                    <select id="ld_status" class="form-control @error('lead_status') is-invalid @enderror" wire:model.defer="lead_status">
                                        @foreach ($statuses as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('lead_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="ld_tags">Tags</label>
                                <input id="ld_tags" type="text" class="form-control @error('tags') is-invalid @enderror" wire:model.defer="tags" placeholder="Ex.: quente, enterprise, inbound">
                                @error('tags') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="text-muted small mt-1">Separe por vírgula.</div>
                            </div>

                            @if ($customFieldDefinitions->isNotEmpty())
                                <hr>
                                <div class="font-weight-semibold mb-2">Campos personalizados</div>

                                <div class="form-row">
                                    @foreach ($customFieldDefinitions as $def)
                                        <div class="form-group col-md-6">
                                            <label for="cf_{{ $def->id }}">
                                                {{ $def->label }}
                                                @if ($def->required)
                                                    <span class="text-danger">*</span>
                                                @endif
                                            </label>

                                            @if ($def->type === 'boolean')
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="cf_{{ $def->id }}" wire:model.defer="custom.{{ $def->id }}">
                                                    <label class="custom-control-label" for="cf_{{ $def->id }}"> </label>
                                                </div>
                                            @elseif ($def->type === 'date')
                                                <input id="cf_{{ $def->id }}" type="date" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'number')
                                                <input id="cf_{{ $def->id }}" type="number" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'select')
                                                <select id="cf_{{ $def->id }}" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                    <option value="">Selecione…</option>
                                                    @foreach ((array) ($def->options['values'] ?? []) as $opt)
                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input id="cf_{{ $def->id }}" type="text" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" wire:click="closeModal">Cancelar</button>
                            @if ($editingId && $lead_status !== 'converted')
                                <button type="button" class="btn btn-outline-primary" wire:click="convert({{ $editingId }})" wire:loading.attr="disabled">
                                    Converter para cliente
                                </button>
                                <button type="button" class="btn btn-outline-primary" wire:click="convertWithOpportunity({{ $editingId }})" wire:loading.attr="disabled">
                                    Converter + oportunidade
                                </button>
                            @endif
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
