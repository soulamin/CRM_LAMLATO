<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="d-flex align-items-center flex-wrap" style="gap: .5rem;">
                                <div class="h4 mb-0">{{ $opportunity->name }}</div>
                                <span class="badge badge-light text-uppercase">{{ $stageLabel }}</span>
                                <span class="badge badge-light">{{ $opportunity->probability ?? 0 }}%</span>
                            </div>
                            <div class="text-muted mt-1">
                                @if ($opportunity->account)
                                    <span>{{ $opportunity->account->name }}</span>
                                @endif
                                @if ($opportunity->amount !== null)
                                    <span class="ml-2">R$ {{ number_format((float) $opportunity->amount, 2, ',', '.') }}</span>
                                @endif
                                @if ($opportunity->close_date)
                                    <span class="ml-2">Fecha: {{ $opportunity->close_date->format('d/m/Y') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <a href="{{ route('crm.opportunities.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Voltar
                            </a>
                            <a href="{{ route('crm.opportunities.kanban') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-columns mr-1"></i> Kanban
                            </a>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Alterar estágio
                                </button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    @foreach ($stages as $key => $label)
                                        <button type="button" class="dropdown-item" wire:click="updateStage('{{ $key }}')">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary" wire:click="openActivity">
                                <i class="fas fa-comment-dots mr-1"></i> Interação
                            </button>
                            <button type="button" class="btn btn-outline-primary" wire:click="openTask">
                                <i class="fas fa-check mr-1"></i> Tarefa
                            </button>
                            <button type="button" class="btn btn-primary" wire:click="openNote">
                                <i class="fas fa-comment mr-1"></i> Comentário
                            </button>
                        </div>
                    </div>

                    @if ($opportunity->tags->isNotEmpty())
                        <div class="mt-3 d-flex flex-wrap" style="gap: .35rem;">
                            @foreach ($opportunity->tags as $tag)
                                <span class="badge badge-light text-uppercase">{{ $tag->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="row">
                <div class="col-12 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Conta</div>
                            <div class="font-weight-semibold">
                                @if ($opportunity->account)
                                    <a href="{{ route('crm.accounts.show', ['account' => $opportunity->account->id]) }}">{{ $opportunity->account->name }}</a>
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Contato principal</div>
                            <div class="font-weight-semibold">
                                @if ($opportunity->primaryContact)
                                    {{ $opportunity->primaryContact->display_name }}
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Responsável</div>
                            <div class="font-weight-semibold">{{ $opportunity->owner?->name ?: '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="font-weight-semibold">Timeline</div>
                    <div class="small text-muted">Interações, tarefas e notas</div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 44px;"></th>
                                    <th>Registro</th>
                                    <th class="d-none d-md-table-cell" style="width: 200px;">Quando</th>
                                    <th class="text-right" style="width: 160px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($timeline as $item)
                                    <tr wire:key="op-tl-{{ $item['kind'] }}-{{ $item['id'] }}">
                                        <td class="align-middle text-center">
                                            @if ($item['kind'] === 'activity')
                                                <i class="fas fa-comment-dots text-primary"></i>
                                            @elseif ($item['kind'] === 'task')
                                                <i class="fas fa-check-circle text-info"></i>
                                            @else
                                                <i class="fas fa-sticky-note text-warning"></i>
                                            @endif
                                        </td>
                                        <td class="align-middle">
                                            @if ($item['kind'] === 'activity')
                                                <div class="d-flex align-items-center" style="gap: .5rem;">
                                                    <span class="badge badge-light text-uppercase">{{ $activityTypes[$item['type']] ?? $item['type'] }}</span>
                                                    <div class="font-weight-semibold">{{ $item['title'] ?: 'Interação' }}</div>
                                                </div>
                                                @if ($item['body'])
                                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($item['body'], 140) }}</div>
                                                @endif
                                                @if ($item['user'])
                                                    <div class="small text-muted">por {{ $item['user'] }}</div>
                                                @endif
                                            @elseif ($item['kind'] === 'task')
                                                <div class="d-flex align-items-center" style="gap: .5rem;">
                                                    <span class="badge badge-light text-uppercase">{{ $taskPriorities[$item['priority']] ?? $item['priority'] }}</span>
                                                    @if (($item['status'] ?? '') === 'done')
                                                        <span class="badge badge-success">Concluída</span>
                                                    @else
                                                        <span class="badge badge-secondary">{{ $item['status'] }}</span>
                                                    @endif
                                                    <div class="font-weight-semibold {{ ($item['status'] ?? '') === 'done' ? 'text-muted' : '' }}" style="{{ ($item['status'] ?? '') === 'done' ? 'text-decoration: line-through;' : '' }}">
                                                        {{ $item['title'] }}
                                                    </div>
                                                </div>
                                                @if ($item['body'])
                                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($item['body'], 140) }}</div>
                                                @endif
                                                @if ($item['assigned_to'])
                                                    <div class="small text-muted">atribuída a {{ $item['assigned_to'] }}</div>
                                                @endif
                                            @else
                                                <div class="font-weight-semibold">Comentário</div>
                                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($item['body'], 180) }}</div>
                                                @if ($item['user'])
                                                    <div class="small text-muted">por {{ $item['user'] }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="d-none d-md-table-cell align-middle">
                                            {{ $item['at']?->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="text-right align-middle">
                                            @if ($item['kind'] === 'task' && ($item['can_toggle'] ?? false))
                                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="toggleTaskDone({{ $item['id'] }})">
                                                    @if (($item['status'] ?? '') === 'done')
                                                        Reabrir
                                                    @else
                                                        Concluir
                                                    @endif
                                                </button>
                                            @endif

                                            @if ($item['can_delete'] ?? false)
                                                @if ($item['kind'] === 'activity')
                                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteActivity({{ $item['id'] }})" wire:confirm="Remover esta interação?">Remover</button>
                                                @elseif ($item['kind'] === 'task')
                                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteTask({{ $item['id'] }})" wire:confirm="Remover esta tarefa?">Remover</button>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteNote({{ $item['id'] }})" wire:confirm="Remover este comentário?">Remover</button>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Sem registros ainda.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @php
                        $timelineTotal = (int) ($opportunity->activities_count + $opportunity->tasks_count + $opportunity->notes_count);
                    @endphp
                    @if ($timelineTotal > $this->timelineLimit)
                        <div class="p-3 text-center">
                            <button type="button" class="btn btn-outline-secondary" wire:click="loadMoreTimeline" wire:loading.attr="disabled">
                                <span wire:loading.remove>Carregar mais</span>
                                <span wire:loading>Carregando…</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($showActivityModal)
        <div class="modal fade show" style="display: block;" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Registrar interação</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModals">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveActivity">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="op_act_type">Tipo</label>
                                    <select id="op_act_type" class="form-control @error('activity_type') is-invalid @enderror" wire:model.defer="activity_type">
                                        @foreach ($activityTypes as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('activity_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="op_act_title">Título</label>
                                    <input id="op_act_title" type="text" class="form-control @error('activity_title') is-invalid @enderror" wire:model.defer="activity_title" autofocus>
                                    @error('activity_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="op_act_desc">Descrição</label>
                                <textarea id="op_act_desc" rows="4" class="form-control @error('activity_description') is-invalid @enderror" wire:model.defer="activity_description"></textarea>
                                @error('activity_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="op_act_start">Início</label>
                                    <input id="op_act_start" type="datetime-local" class="form-control @error('activity_starts_at') is-invalid @enderror" wire:model.defer="activity_starts_at">
                                    @error('activity_starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="op_act_end">Fim</label>
                                    <input id="op_act_end" type="datetime-local" class="form-control @error('activity_ends_at') is-invalid @enderror" wire:model.defer="activity_ends_at">
                                    @error('activity_ends_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" wire:click="closeModals">Cancelar</button>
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

    @if ($showTaskModal)
        <div class="modal fade show" style="display: block;" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Criar tarefa</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModals">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveTask">
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="op_tk_title">Título</label>
                                <input id="op_tk_title" type="text" class="form-control @error('task_title') is-invalid @enderror" wire:model.defer="task_title" autofocus>
                                @error('task_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-group">
                                <label for="op_tk_desc">Descrição</label>
                                <textarea id="op_tk_desc" rows="3" class="form-control @error('task_description') is-invalid @enderror" wire:model.defer="task_description"></textarea>
                                @error('task_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="op_tk_due">Vencimento</label>
                                    <input id="op_tk_due" type="datetime-local" class="form-control @error('task_due_at') is-invalid @enderror" wire:model.defer="task_due_at">
                                    @error('task_due_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="op_tk_prio">Prioridade</label>
                                    <select id="op_tk_prio" class="form-control @error('task_priority') is-invalid @enderror" wire:model.defer="task_priority">
                                        @foreach ($taskPriorities as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('task_priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" wire:click="closeModals">Cancelar</button>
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

    @if ($showNoteModal)
        <div class="modal fade show" style="display: block;" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Adicionar comentário</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModals">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveNote">
                        <div class="modal-body">
                            <div class="form-group mb-0">
                                <label for="op_note_body">Comentário</label>
                                <textarea id="op_note_body" rows="6" class="form-control @error('note_body') is-invalid @enderror" wire:model.defer="note_body" autofocus></textarea>
                                @error('note_body') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" wire:click="closeModals">Cancelar</button>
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

