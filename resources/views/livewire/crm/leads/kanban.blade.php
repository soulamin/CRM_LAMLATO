<div>
    <div id="crm-kanban-{{ $this->getId() }}">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                            <div>
                                <div class="h4 mb-1">Leads · Kanban</div>
                                <div class="text-muted">Arraste cards entre colunas para atualizar o status</div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                                <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar leads…" style="min-width: 260px;">
                                <a href="{{ route('crm.leads.index') }}" class="btn btn-light">
                                    <i class="fas fa-list mr-1"></i> Lista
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
                <div class="crm-kanban" wire:loading.class="crm-kanban-loading">
                    @foreach ($statuses as $statusKey => $statusLabel)
                        @php
                            $items = $leadsByStatus->get($statusKey, collect());
                        @endphp
                        <div class="crm-kanban-column" data-kanban-column data-status="{{ $statusKey }}">
                            <div class="crm-kanban-column-header">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="font-weight-semibold">{{ $statusLabel }}</span>
                                    <span class="badge badge-light">{{ $items->count() }}</span>
                                </div>
                            </div>
                            <div class="crm-kanban-column-body">
                                @forelse ($items as $lead)
                                    <div
                                        class="crm-kanban-card"
                                        data-kanban-card
                                        data-id="{{ $lead->id }}"
                                        draggable="true"
                                        wire:key="kb-{{ $statusKey }}-{{ $lead->id }}"
                                        role="button"
                                        tabindex="0"
                                        wire:click="openEdit({{ $lead->id }})"
                                    >
                                        <div class="d-flex align-items-start justify-content-between" style="gap: .5rem;">
                                            <div class="font-weight-semibold">{{ $lead->display_name }}</div>
                                            <span class="badge badge-light">{{ $lead->score }}/100</span>
                                        </div>
                                        @if ($lead->account?->name || $lead->company)
                                            <div class="small text-muted">{{ $lead->account?->name ?? $lead->company }}</div>
                                        @endif
                                        <div class="small text-muted">{{ $lead->email }} {{ $lead->phone ? '· '.$lead->phone : '' }}</div>

                                        @if ($lead->tags->isNotEmpty())
                                            <div class="mt-2 d-flex flex-wrap" style="gap: .35rem;">
                                                @foreach ($lead->tags->take(4) as $tag)
                                                    <span class="badge badge-light text-uppercase">{{ $tag->name }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-muted small p-2">Sem leads</div>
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
                            <h5 class="modal-title">{{ $editingId ? 'Editar lead' : 'Novo lead' }}</h5>
                            <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <form wire:submit.prevent="save">
                            <div class="modal-body">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="kb_first">Nome</label>
                                        <input id="kb_first" type="text" class="form-control @error('first_name') is-invalid @enderror" wire:model.defer="first_name">
                                        @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="kb_last">Sobrenome</label>
                                        <input id="kb_last" type="text" class="form-control @error('last_name') is-invalid @enderror" wire:model.defer="last_name">
                                        @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="kb_email">Email</label>
                                        <input id="kb_email" type="email" class="form-control @error('email') is-invalid @enderror" wire:model.defer="email">
                                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="kb_phone">Telefone</label>
                                        <input id="kb_phone" type="text" class="form-control @error('phone') is-invalid @enderror" wire:model.defer="phone">
                                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="kb_company">Empresa</label>
                                        <input id="kb_company" type="text" class="form-control @error('company') is-invalid @enderror" wire:model.defer="company">
                                        @error('company') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="kb_account">Associar à empresa</label>
                                        <select id="kb_account" class="form-control @error('account_id') is-invalid @enderror" wire:model.defer="account_id">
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
                                        <label for="kb_source">Origem</label>
                                        <input id="kb_source" type="text" class="form-control @error('source') is-invalid @enderror" wire:model.defer="source">
                                        @error('source') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="kb_status">Status</label>
                                        <select id="kb_status" class="form-control @error('lead_status') is-invalid @enderror" wire:model.defer="lead_status">
                                            @foreach ($statuses as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('lead_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="kb_tags">Tags</label>
                                    <input id="kb_tags" type="text" class="form-control @error('tags') is-invalid @enderror" wire:model.defer="tags" placeholder="Ex.: quente, enterprise, inbound">
                                    @error('tags') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="text-muted small mt-1">Separe por vírgula.</div>
                                </div>

                                @if ($customFieldDefinitions->isNotEmpty())
                                    <hr>
                                    <div class="font-weight-semibold mb-2">Campos personalizados</div>

                                    <div class="form-row">
                                        @foreach ($customFieldDefinitions as $def)
                                            <div class="form-group col-md-6">
                                                <label for="kb_cf_{{ $def->id }}">
                                                    {{ $def->label }}
                                                    @if ($def->required)
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>

                                                @if ($def->type === 'boolean')
                                                    <div class="custom-control custom-switch">
                                                        <input type="checkbox" class="custom-control-input" id="kb_cf_{{ $def->id }}" wire:model.defer="custom.{{ $def->id }}">
                                                        <label class="custom-control-label" for="kb_cf_{{ $def->id }}"> </label>
                                                    </div>
                                                @elseif ($def->type === 'date')
                                                    <input id="kb_cf_{{ $def->id }}" type="date" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                @elseif ($def->type === 'number')
                                                    <input id="kb_cf_{{ $def->id }}" type="number" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                @elseif ($def->type === 'select')
                                                    <select id="kb_cf_{{ $def->id }}" class="form-control" wire:model.defer="custom.{{ $def->id }}">
                                                        <option value="">Selecione…</option>
                                                        @foreach ((array) ($def->options['values'] ?? []) as $opt)
                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input id="kb_cf_{{ $def->id }}" type="text" class="form-control" wire:model.defer="custom.{{ $def->id }}">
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

    <script>
        (() => {
            const componentId = @js($this->getId());
            const init = () => {
                const root = document.getElementById('crm-kanban-' + componentId);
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
                        const id = e.dataTransfer.getData('text/plain');
                        const status = col.dataset.status;
                        if (!id || !status) return;
                        window.Livewire?.find(componentId)?.call('move', parseInt(id, 10), status);
                    });
                });
            };

            document.addEventListener('livewire:init', () => {
                init();
                window.Livewire?.hook?.('commit', ({ component, succeed }) => {
                    if (component.id !== componentId) return;
                    succeed(() => init());
                });
            });

            document.addEventListener('livewire:navigated', init);
        })();
    </script>
</div>
