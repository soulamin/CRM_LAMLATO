<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">Oportunidades</div>
                            <div class="text-muted">Pipeline comercial</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar oportunidades…" style="min-width: 260px;">
                            <select wire:model.live="stage" class="form-control" style="min-width: 210px;">
                                <option value="">Todos os estágios</option>
                                @foreach ($stages as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <select wire:model.live="accountFilter" class="form-control" style="min-width: 230px;">
                                <option value="">Todas as contas</option>
                                @foreach ($accountsForSelect as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                            <a href="{{ route('crm.opportunities.kanban') }}" class="btn btn-light">
                                <i class="fas fa-columns mr-1"></i> Kanban
                            </a>
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-plus mr-1"></i> Nova
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex" style="gap: .75rem; overflow: auto; padding-bottom: .25rem;">
                        @foreach ($stages as $key => $label)
                            @php
                                $p = $pipeline->get($key);
                                $count = (int) ($p->total_count ?? 0);
                                $amount = (float) ($p->total_amount ?? 0);
                            @endphp
                            <div class="p-3 border rounded" style="min-width: 220px; background: rgba(255, 255, 255, .6);">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="font-weight-semibold">{{ $label }}</div>
                                    <span class="badge badge-light">{{ $count }}</span>
                                </div>
                                <div class="mt-2 text-muted small">Total</div>
                                <div class="h5 mb-0">R$ {{ number_format($amount, 2, ',', '.') }}</div>
                            </div>
                        @endforeach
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
                                        <th>Oportunidade</th>
                                        <th class="d-none d-md-table-cell">Conta</th>
                                        <th class="d-none d-md-table-cell">Estágio</th>
                                        <th class="text-right">Valor</th>
                                        <th class="text-right" style="width: 160px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($opportunities as $opp)
                                        <tr wire:key="op-{{ $opp->id }}">
                                            <td>
                                                <a href="{{ route('crm.opportunities.show', ['opportunity' => $opp->id]) }}" class="font-weight-semibold text-dark">
                                                    {{ $opp->name }}
                                                </a>
                                                <div class="small text-muted">
                                                    @if ($opp->close_date) Fechamento: {{ $opp->close_date->format('d/m/Y') }} @endif
                                                    @if ($opp->probability !== null) · {{ $opp->probability }}% @endif
                                                </div>
                                                @if ($opp->tags->isNotEmpty())
                                                    <div class="mt-1">
                                                        @foreach ($opp->tags->take(4) as $tag)
                                                            <span class="badge badge-light text-uppercase mr-1">{{ $tag->name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell">{{ $opp->account?->name }}</td>
                                            <td class="d-none d-md-table-cell">
                                                <span class="badge badge-light text-uppercase">{{ $stages[$opp->stage] ?? $opp->stage }}</span>
                                            </td>
                                            <td class="text-right">
                                                @if ($opp->amount !== null)
                                                    R$ {{ number_format((float) $opp->amount, 2, ',', '.') }}
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $opp->id }})">Editar</button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $opp->id }})" wire:confirm="Remover esta oportunidade?">Remover</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Nenhuma oportunidade encontrada.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3">
                            {{ $opportunities->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar oportunidade' : 'Nova oportunidade' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="op_name">Nome</label>
                                <input id="op_name" type="text" class="form-control @error('name') is-invalid @enderror" wire:model.defer="name" autofocus>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="op_account">Conta</label>
                                    <select id="op_account" class="form-control @error('account_id') is-invalid @enderror" wire:model.defer="account_id">
                                        <option value="">Sem conta</option>
                                        @foreach ($accountsForSelect as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="op_stage">Estágio</label>
                                    <select id="op_stage" class="form-control @error('opportunity_stage') is-invalid @enderror" wire:model.defer="opportunity_stage">
                                        @foreach ($stages as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('opportunity_stage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="op_amount">Valor (R$)</label>
                                    <input id="op_amount" type="number" step="0.01" class="form-control @error('amount') is-invalid @enderror" wire:model.defer="amount">
                                    @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="op_prob">Probabilidade (%)</label>
                                    <input id="op_prob" type="number" min="0" max="100" class="form-control @error('probability') is-invalid @enderror" wire:model.defer="probability">
                                    @error('probability') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="op_close">Fechamento</label>
                                    <input id="op_close" type="date" class="form-control @error('close_date') is-invalid @enderror" wire:model.defer="close_date">
                                    @error('close_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="op_tags">Tags</label>
                                <input id="op_tags" type="text" class="form-control @error('tags') is-invalid @enderror" wire:model.defer="tags" placeholder="Ex.: alto_valor, urgente, renovação">
                                @error('tags') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="text-muted small mt-1">Separe por vírgula.</div>
                            </div>

                            @if ($customFieldDefinitions->isNotEmpty())
                                <hr>
                                <div class="font-weight-semibold mb-2">Campos personalizados</div>

                                <div class="form-row">
                                    @foreach ($customFieldDefinitions as $def)
                                        <div class="form-group col-md-6">
                                            <label for="op_cf_{{ $def->id }}">
                                                {{ $def->label }}
                                                @if ($def->required)
                                                    <span class="text-danger">*</span>
                                                @endif
                                            </label>

                                            @if ($def->type === 'boolean')
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="op_cf_{{ $def->id }}" wire:model.defer="custom.{{ $def->id }}">
                                                    <label class="custom-control-label" for="op_cf_{{ $def->id }}"> </label>
                                                </div>
                                            @elseif ($def->type === 'date')
                                                <input id="op_cf_{{ $def->id }}" type="date" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'number')
                                                <input id="op_cf_{{ $def->id }}" type="number" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                            @elseif ($def->type === 'select')
                                                <select id="op_cf_{{ $def->id }}" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                    <option value="">Selecione…</option>
                                                    @foreach ((array) ($def->options['values'] ?? []) as $opt)
                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input id="op_cf_{{ $def->id }}" type="text" class="form-control" wire:model.defer="custom.{{ $def->id }}">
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
