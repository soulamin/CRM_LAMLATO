<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">{{ $account->name }}</div>
                            <div class="text-muted">
                                @if ($account->website)
                                    <a href="{{ $account->website }}" target="_blank" rel="noopener noreferrer">{{ $account->website }}</a>
                                @endif
                                @if ($account->phone)
                                    <span class="ml-2">{{ $account->phone }}</span>
                                @endif
                                @php
                                    $location = trim(implode(', ', array_filter([$account->city, $account->state, $account->country])));
                                @endphp
                                @if ($location)
                                    <span class="ml-2">{{ $location }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <a href="{{ route('crm.accounts.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Voltar
                            </a>
                            <a href="{{ route('crm.accounts.index', ['edit' => $account->id]) }}" class="btn btn-outline-secondary">
                                <i class="fas fa-pen mr-1"></i> Editar
                            </a>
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
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="row">
                <div class="col-6 col-lg-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Contatos</div>
                            <div class="h4 mb-0">{{ $account->contacts_count }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Oportunidades</div>
                            <div class="h4 mb-0">{{ $account->opportunities_count }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Leads</div>
                            <div class="h4 mb-0">{{ $account->leads_count }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Interações</div>
                            <div class="h4 mb-0">{{ $account->activities_count }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Tarefas</div>
                            <div class="h4 mb-0">{{ $account->tasks_count }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-muted small">Notas</div>
                            <div class="h4 mb-0">{{ $account->notes_count }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="font-weight-semibold">Contatos</div>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('crm.contacts.index', ['create' => 1, 'account_id' => $account->id]) }}">Novo</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Contato</th>
                                    <th class="d-none d-md-table-cell">Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($contacts as $c)
                                    <tr wire:key="acc-ct-{{ $c->id }}">
                                        <td>
                                            <div class="font-weight-semibold">{{ trim($c->first_name.' '.$c->last_name) ?: ($c->email ?? '—') }}</div>
                                            @if ($c->title)
                                                <div class="small text-muted">{{ $c->title }}</div>
                                            @endif
                                        </td>
                                        <td class="d-none d-md-table-cell">{{ $c->email }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">Nenhum contato cadastrado.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="font-weight-semibold">Oportunidades</div>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('crm.opportunities.index', ['create' => 1, 'account_id' => $account->id]) }}">Nova</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Nome</th>
                                    <th class="d-none d-md-table-cell">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($opportunities as $o)
                                    <tr wire:key="acc-op-{{ $o->id }}">
                                        <td>
                                            <div class="font-weight-semibold">{{ $o->name }}</div>
                                            @if ($o->stage)
                                                <div class="small text-muted">{{ $o->stage }}</div>
                                            @endif
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            @if (! is_null($o->amount))
                                                R$ {{ number_format((float) $o->amount, 2, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">Nenhuma oportunidade cadastrada.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="font-weight-semibold">Leads associados</div>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('crm.leads.index', ['create' => 1, 'account_id' => $account->id]) }}">Novo</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Lead</th>
                                    <th class="d-none d-md-table-cell">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($leads as $l)
                                    <tr wire:key="acc-le-{{ $l->id }}">
                                        <td>
                                            <div class="font-weight-semibold">{{ trim($l->first_name.' '.$l->last_name) ?: ($l->email ?? '—') }}</div>
                                            @if ($l->company)
                                                <div class="small text-muted">{{ $l->company }}</div>
                                            @endif
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            <span class="badge badge-light text-uppercase">{{ $l->status }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">Nenhum lead associado.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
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
                                    <tr wire:key="acc-tl-{{ $item['kind'] }}-{{ $item['id'] }}">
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
                        $timelineTotal = (int) ($account->activities_count + $account->tasks_count + $account->notes_count);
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
                                    <label for="acc_act_type">Tipo</label>
                                    <select id="acc_act_type" class="form-control @error('activity_type') is-invalid @enderror" wire:model.defer="activity_type">
                                        @foreach ($activityTypes as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('activity_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="acc_act_title">Título</label>
                                    <input id="acc_act_title" type="text" class="form-control @error('activity_title') is-invalid @enderror" wire:model.defer="activity_title" autofocus>
                                    @error('activity_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="acc_act_desc">Descrição</label>
                                <textarea id="acc_act_desc" rows="4" class="form-control @error('activity_description') is-invalid @enderror" wire:model.defer="activity_description"></textarea>
                                @error('activity_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="acc_act_start">Início</label>
                                    <input id="acc_act_start" type="datetime-local" class="form-control @error('activity_starts_at') is-invalid @enderror" wire:model.defer="activity_starts_at">
                                    @error('activity_starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="acc_act_end">Fim</label>
                                    <input id="acc_act_end" type="datetime-local" class="form-control @error('activity_ends_at') is-invalid @enderror" wire:model.defer="activity_ends_at">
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
                                <label for="acc_tk_title">Título</label>
                                <input id="acc_tk_title" type="text" class="form-control @error('task_title') is-invalid @enderror" wire:model.defer="task_title" autofocus>
                                @error('task_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-group">
                                <label for="acc_tk_desc">Descrição</label>
                                <textarea id="acc_tk_desc" rows="3" class="form-control @error('task_description') is-invalid @enderror" wire:model.defer="task_description"></textarea>
                                @error('task_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="acc_tk_due">Vencimento</label>
                                    <input id="acc_tk_due" type="datetime-local" class="form-control @error('task_due_at') is-invalid @enderror" wire:model.defer="task_due_at">
                                    @error('task_due_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="acc_tk_prio">Prioridade</label>
                                    <select id="acc_tk_prio" class="form-control @error('task_priority') is-invalid @enderror" wire:model.defer="task_priority">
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
                                <label for="acc_note_body">Comentário</label>
                                <textarea id="acc_note_body" rows="6" class="form-control @error('note_body') is-invalid @enderror" wire:model.defer="note_body" autofocus></textarea>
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
