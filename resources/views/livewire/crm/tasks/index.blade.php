<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">Tarefas</div>
                            <div class="text-muted">Seu backlog pessoal</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Buscar tarefas…" style="min-width: 260px;">
                            <select wire:model.live="status" class="form-control" style="min-width: 210px;">
                                <option value="">Todos os status</option>
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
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
                                        <th style="width: 44px;"></th>
                                        <th>Tarefa</th>
                                        <th class="d-none d-md-table-cell">Prioridade</th>
                                        <th class="d-none d-md-table-cell">Vencimento</th>
                                        <th class="text-right" style="width: 160px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($tasks as $task)
                                        <tr wire:key="tk-{{ $task->id }}">
                                            <td class="align-middle text-center">
                                                <button type="button" class="btn btn-sm btn-link" wire:click="toggleDone({{ $task->id }})">
                                                    @if ($task->status === 'done')
                                                        <i class="fas fa-check-circle text-success"></i>
                                                    @else
                                                        <i class="far fa-circle text-muted"></i>
                                                    @endif
                                                </button>
                                            </td>
                                            <td class="align-middle">
                                                <div class="font-weight-semibold {{ $task->status === 'done' ? 'text-muted' : '' }}" style="{{ $task->status === 'done' ? 'text-decoration: line-through;' : '' }}">
                                                    {{ $task->title }}
                                                </div>
                                                @php
                                                    $related = $task->taskable;
                                                    $relatedName = $related?->name ?? $related?->display_name ?? $related?->title ?? $related?->email ?? null;
                                                    $relatedType = class_basename($task->taskable_type);
                                                @endphp
                                                @if ($relatedName && $task->taskable_type !== \App\Models\User::class)
                                                    <div class="small text-muted">{{ $relatedType }} · {{ $relatedName }}</div>
                                                @endif
                                                @if ($task->description)
                                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($task->description, 80) }}</div>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell align-middle">
                                                <span class="badge badge-light text-uppercase">{{ $priorities[$task->priority] ?? $task->priority }}</span>
                                            </td>
                                            <td class="d-none d-md-table-cell align-middle">
                                                @if ($task->due_at)
                                                    {{ $task->due_at->format('d/m/Y H:i') }}
                                                @endif
                                            </td>
                                            <td class="text-right align-middle">
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $task->id }})">Editar</button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $task->id }})" wire:confirm="Remover esta tarefa?">Remover</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Nenhuma tarefa encontrada.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3">
                            {{ $tasks->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar tarefa' : 'Nova tarefa' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="tk_title">Título</label>
                                <input id="tk_title" type="text" class="form-control @error('title') is-invalid @enderror" wire:model.defer="title" autofocus>
                                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="tk_taskable_type">Relacionado a</label>
                                    <select id="tk_taskable_type" class="form-control @error('taskable_type') is-invalid @enderror" wire:model="taskable_type">
                                        <option value="{{ \App\Models\User::class }}">Eu</option>
                                        <option value="{{ \App\Models\Account::class }}">Conta</option>
                                        <option value="{{ \App\Models\Contact::class }}">Contato</option>
                                        <option value="{{ \App\Models\Lead::class }}">Lead</option>
                                        <option value="{{ \App\Models\Opportunity::class }}">Oportunidade</option>
                                    </select>
                                    @error('taskable_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="tk_taskable_id">Registro</label>
                                    @if ($taskable_type === \App\Models\User::class)
                                        <input id="tk_taskable_id" type="text" class="form-control" value="Eu" disabled>
                                    @elseif ($taskable_type === \App\Models\Account::class)
                                        <select id="tk_taskable_id" class="form-control @error('taskable_id') is-invalid @enderror" wire:model.defer="taskable_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['accounts'] as $acc)
                                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($taskable_type === \App\Models\Contact::class)
                                        <select id="tk_taskable_id" class="form-control @error('taskable_id') is-invalid @enderror" wire:model.defer="taskable_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['contacts'] as $c)
                                                <option value="{{ $c->id }}">{{ trim($c->first_name.' '.$c->last_name) ?: $c->email }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($taskable_type === \App\Models\Lead::class)
                                        <select id="tk_taskable_id" class="form-control @error('taskable_id') is-invalid @enderror" wire:model.defer="taskable_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['leads'] as $l)
                                                <option value="{{ $l->id }}">{{ trim($l->first_name.' '.$l->last_name) ?: ($l->company ?: $l->email) }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($taskable_type === \App\Models\Opportunity::class)
                                        <select id="tk_taskable_id" class="form-control @error('taskable_id') is-invalid @enderror" wire:model.defer="taskable_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['opportunities'] as $o)
                                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @error('taskable_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="tk_desc">Descrição</label>
                                <textarea id="tk_desc" rows="3" class="form-control @error('description') is-invalid @enderror" wire:model.defer="description"></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="tk_due">Vencimento</label>
                                    <input id="tk_due" type="datetime-local" class="form-control @error('due_at') is-invalid @enderror" wire:model.defer="due_at">
                                    @error('due_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="tk_prio">Prioridade</label>
                                    <select id="tk_prio" class="form-control @error('priority') is-invalid @enderror" wire:model.defer="priority">
                                        @foreach ($priorities as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="tk_status">Status</label>
                                    <select id="tk_status" class="form-control @error('task_status') is-invalid @enderror" wire:model.defer="task_status">
                                        @foreach ($statuses as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('task_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
