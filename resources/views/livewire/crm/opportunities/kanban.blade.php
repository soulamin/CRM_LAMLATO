<div>
    <div id="crm-opportunity-kanban-{{ $this->getId() }}">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                            <div>
                                <div class="h4 mb-1">Oportunidades · Kanban</div>
                                <div class="text-muted">Arraste cards entre colunas para atualizar o estágio</div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                                <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar oportunidades…" style="min-width: 260px;">
                                <a href="{{ route('crm.opportunities.index') }}" class="btn btn-light">
                                    <i class="fas fa-list mr-1"></i> Lista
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
                <div class="crm-kanban" wire:loading.class="crm-kanban-loading">
                    @foreach ($stages as $stageKey => $stageLabel)
                        @php
                            $items = collect($columns[$stageKey] ?? []);
                            $p = $pipeline->get($stageKey);
                            $count = (int) ($p->total_count ?? $items->count());
                            $amount = (float) ($p->total_amount ?? 0);
                        @endphp
                        <div class="crm-kanban-column" data-kanban-column data-stage="{{ $stageKey }}">
                            <div class="crm-kanban-column-header">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="font-weight-semibold">{{ $stageLabel }}</span>
                                    <span class="badge badge-light">{{ $count }}</span>
                                </div>
                                <div class="small text-muted mt-1">R$ {{ number_format($amount, 2, ',', '.') }}</div>
                            </div>
                            <div class="crm-kanban-column-body">
                                @forelse ($items as $opportunity)
                                    <div
                                        class="crm-kanban-card"
                                        data-kanban-card
                                        data-id="{{ $opportunity->id }}"
                                        draggable="true"
                                        wire:key="opkb-{{ $stageKey }}-{{ $opportunity->id }}"
                                        role="button"
                                        tabindex="0"
                                        wire:click="openEdit({{ $opportunity->id }})"
                                    >
                                        <div class="d-flex align-items-start justify-content-between" style="gap: .5rem;">
                                            <div class="font-weight-semibold">{{ $opportunity->name }}</div>
                                            <span class="badge badge-light">{{ $opportunity->probability ?? 0 }}%</span>
                                        </div>

                                        <div class="small text-muted">{{ $opportunity->account?->name }}</div>

                                        <div class="d-flex align-items-center justify-content-between mt-1" style="gap: .5rem;">
                                            <div class="small text-muted">
                                                @if ($opportunity->close_date)
                                                    Fecha: {{ $opportunity->close_date->format('d/m/Y') }}
                                                @else
                                                    Sem data
                                                @endif
                                            </div>
                                            <div class="font-weight-semibold">
                                                @if ($opportunity->amount !== null)
                                                    R$ {{ number_format((float) $opportunity->amount, 2, ',', '.') }}
                                                @else
                                                    —
                                                @endif
                                            </div>
                                        </div>

                                        @if ($opportunity->tags->isNotEmpty())
                                            <div class="mt-2 d-flex flex-wrap" style="gap: .35rem;">
                                                @foreach ($opportunity->tags->take(4) as $tag)
                                                    <span class="badge badge-light text-uppercase">{{ $tag->name }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-muted small p-2">Sem oportunidades</div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>

                <div wire:loading.delay class="mt-2">
                    <div class="skeleton" style="height: 14px; width: 260px;"></div>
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
                                    <label for="opk_name">Nome</label>
                                    <input id="opk_name" type="text" class="form-control @error('name') is-invalid @enderror" wire:model.defer="name">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="opk_account">Conta</label>
                                        <select id="opk_account" class="form-control @error('account_id') is-invalid @enderror" wire:model.defer="account_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($accountsForSelect as $acc)
                                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="opk_stage">Estágio</label>
                                        <select id="opk_stage" class="form-control @error('opportunity_stage') is-invalid @enderror" wire:model.defer="opportunity_stage">
                                            @foreach ($stages as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('opportunity_stage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label for="opk_amount">Valor (R$)</label>
                                        <input id="opk_amount" type="number" step="0.01" class="form-control @error('amount') is-invalid @enderror" wire:model.defer="amount">
                                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="opk_prob">Probabilidade (%)</label>
                                        <input id="opk_prob" type="number" min="0" max="100" class="form-control @error('probability') is-invalid @enderror" wire:model.defer="probability">
                                        @error('probability') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="opk_close">Fechamento</label>
                                        <input id="opk_close" type="date" class="form-control @error('close_date') is-invalid @enderror" wire:model.defer="close_date">
                                        @error('close_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="opk_tags">Tags</label>
                                    <input id="opk_tags" type="text" class="form-control @error('tags') is-invalid @enderror" wire:model.defer="tags" placeholder="Ex.: alto_valor, urgente, renovação">
                                    @error('tags') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="text-muted small mt-1">Separe por vírgula.</div>
                                </div>

                                @if ($customFieldDefinitions->isNotEmpty())
                                    <hr>
                                    <div class="font-weight-semibold mb-2">Campos personalizados</div>

                                    <div class="form-row">
                                        @foreach ($customFieldDefinitions as $def)
                                            <div class="form-group col-md-6">
                                                <label for="opk_cf_{{ $def->id }}">
                                                    {{ $def->label }}
                                                    @if ($def->required)
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>

                                                @if ($def->type === 'boolean')
                                                    <div class="custom-control custom-switch">
                                                        <input type="checkbox" class="custom-control-input" id="opk_cf_{{ $def->id }}" wire:model.defer="custom.{{ $def->id }}">
                                                        <label class="custom-control-label" for="opk_cf_{{ $def->id }}"> </label>
                                                    </div>
                                                @elseif ($def->type === 'date')
                                                    <input id="opk_cf_{{ $def->id }}" type="date" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                @elseif ($def->type === 'number')
                                                    <input id="opk_cf_{{ $def->id }}" type="number" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                @elseif ($def->type === 'select')
                                                    <select id="opk_cf_{{ $def->id }}" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                        <option value="">Selecione…</option>
                                                        @foreach ((array) ($def->options['values'] ?? []) as $opt)
                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input id="opk_cf_{{ $def->id }}" type="text" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="modal-footer">
                                @if ($editingId)
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        wire:click="delete({{ $editingId }})"
                                        wire:confirm="Remover esta oportunidade?"
                                    >
                                        Remover
                                    </button>
                                @endif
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

    <script>
        (() => {
            const componentId = @js($this->getId());
            const init = () => {
                const root = document.getElementById('crm-opportunity-kanban-' + componentId);
                if (!root) return;

                root.querySelectorAll('[data-kanban-card]').forEach((card) => {
                    if (card.dataset.bound === '1') return;
                    card.dataset.bound = '1';

                    card.addEventListener('dragstart', (e) => {
                        e.dataTransfer.setData('text/plain', card.dataset.id);
                        e.dataTransfer.effectAllowed = 'move';
                        card.classList.add('crm-kanban-card-dragging');
                    });

                    card.addEventListener('dragend', () => {
                        card.classList.remove('crm-kanban-card-dragging');
                    });
                });

                root.querySelectorAll('[data-kanban-column]').forEach((col) => {
                    if (col.dataset.bound === '1') return;
                    col.dataset.bound = '1';

                    col.addEventListener('dragover', (e) => {
                        e.preventDefault();
                        col.classList.add('crm-kanban-column-dragover');
                    });

                    col.addEventListener('dragleave', () => {
                        col.classList.remove('crm-kanban-column-dragover');
                    });

                    col.addEventListener('drop', (e) => {
                        e.preventDefault();
                        col.classList.remove('crm-kanban-column-dragover');

                        const id = Number(e.dataTransfer.getData('text/plain'));
                        const stage = col.dataset.stage;
                        if (!id || !stage) return;

                        Livewire.find(componentId)?.call('move', id, stage);
                    });
                });
            };

            document.addEventListener('livewire:navigated', init);
            document.addEventListener('DOMContentLoaded', init);
        })();
    </script>
</div>

