<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">Campos personalizados</div>
                            <div class="text-muted">Configuração aplicada em {{ $entityLabel }}</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar campos…" style="min-width: 260px;">
                            <select wire:model.live="entity" class="form-control" style="min-width: 210px;">
                                @foreach ($entities as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-plus mr-1"></i> Novo campo
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Label</th>
                                    <th class="d-none d-md-table-cell">Key</th>
                                    <th class="d-none d-md-table-cell">Tipo</th>
                                    <th class="d-none d-md-table-cell">Obrigatório</th>
                                    <th class="d-none d-md-table-cell">Ativo</th>
                                    <th class="text-right" style="width: 160px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($definitions as $def)
                                    <tr wire:key="cdf-{{ $def->id }}">
                                        <td>
                                            <div class="font-weight-semibold">{{ $def->label }}</div>
                                            @if ($def->type === 'select')
                                                <div class="small text-muted">{{ implode(', ', (array) ($def->options['values'] ?? [])) }}</div>
                                            @endif
                                        </td>
                                        <td class="d-none d-md-table-cell"><code>{{ $def->key }}</code></td>
                                        <td class="d-none d-md-table-cell"><span class="badge badge-light text-uppercase">{{ $def->type }}</span></td>
                                        <td class="d-none d-md-table-cell">{{ $def->required ? 'Sim' : 'Não' }}</td>
                                        <td class="d-none d-md-table-cell">{{ $def->active ? 'Sim' : 'Não' }}</td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $def->id }})">Editar</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $def->id }})" wire:confirm="Remover este campo?">Remover</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Nenhum campo encontrado.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3">
                        {{ $definitions->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar campo' : 'Novo campo' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="cf_label">Label</label>
                                    <input id="cf_label" type="text" class="form-control @error('label') is-invalid @enderror" wire:model.defer="label" autofocus>
                                    @error('label') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="cf_key">Key</label>
                                    <input id="cf_key" type="text" class="form-control @error('key') is-invalid @enderror" wire:model.defer="key" placeholder="ex: segmento">
                                    @error('key') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="text-muted small mt-1">Use apenas letras minúsculas, números e underscore.</div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="cf_type">Tipo</label>
                                    <select id="cf_type" class="form-control @error('type') is-invalid @enderror" wire:model.defer="type">
                                        @foreach ($types as $t)
                                            <option value="{{ $t }}">{{ $t }}</option>
                                        @endforeach
                                    </select>
                                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="cf_sort">Ordem</label>
                                    <input id="cf_sort" type="number" class="form-control @error('sort_order') is-invalid @enderror" wire:model.defer="sort_order">
                                    @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Opções</label>
                                    <input type="text" class="form-control @error('options_raw') is-invalid @enderror" wire:model.defer="options_raw" placeholder="somente para select">
                                    @error('options_raw') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="text-muted small mt-1">Ex.: A, B, C</div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="cf_required" wire:model.defer="required">
                                        <label class="custom-control-label" for="cf_required">Obrigatório</label>
                                    </div>
                                </div>
                                <div class="form-group col-md-6">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="cf_active" wire:model.defer="active">
                                        <label class="custom-control-label" for="cf_active">Ativo</label>
                                    </div>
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
