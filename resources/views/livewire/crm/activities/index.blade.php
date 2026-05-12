<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h4 mb-1">Atividades</div>
                            <div class="text-muted">Linha do tempo do seu trabalho</div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row" style="gap: .5rem;">
                            <select wire:model.live="type" class="form-control" style="min-width: 210px;">
                                <option value="">Todos os tipos</option>
                                @foreach ($types as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary" wire:click="openCreate">
                                <i class="fas fa-plus mr-1"></i> Registrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div wire:loading.delay>
                        <div class="skeleton" style="height: 14px; width: 60%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 80%;"></div>
                        <div class="skeleton mt-2" style="height: 14px; width: 72%;"></div>
                    </div>

                    <div wire:loading.remove>
                        <div class="timeline">
                            @forelse ($activities as $activity)
                                <div wire:key="ac-{{ $activity->id }}">
                                    <i class="fas fa-circle bg-primary"></i>
                                    <div class="timeline-item">
                                        <span class="time text-muted"><i class="far fa-clock"></i> {{ $activity->created_at->format('d/m/Y H:i') }}</span>
                                        <h3 class="timeline-header">
                                            <span class="badge badge-light text-uppercase">{{ $types[$activity->type] ?? $activity->type }}</span>
                                            <span class="ml-2">{{ $activity->title ?: 'Sem título' }}</span>
                                        </h3>
                                        @php
                                            $subject = $activity->subject;
                                            $subjectName = $subject?->name ?? $subject?->display_name ?? $subject?->title ?? $subject?->email ?? null;
                                            $subjectType = class_basename($activity->subject_type);
                                        @endphp
                                        @if ($subjectName)
                                            <div class="px-3 pb-2 small text-muted">{{ $subjectType }} · {{ $subjectName }}</div>
                                        @endif
                                        @if ($activity->description)
                                            <div class="timeline-body">
                                                {{ $activity->description }}
                                            </div>
                                        @endif
                                        <div class="timeline-footer">
                                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="openEdit({{ $activity->id }})">Editar</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $activity->id }})" wire:confirm="Remover esta atividade?">Remover</button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div>
                                    <i class="fas fa-check bg-success"></i>
                                    <div class="timeline-item">
                                        <h3 class="timeline-header">Sem atividades</h3>
                                        <div class="timeline-body text-muted">Registre ligações, emails, reuniões e notas.</div>
                                    </div>
                                </div>
                            @endforelse
                            <div>
                                <i class="far fa-clock bg-gray"></i>
                            </div>
                        </div>

                        <div class="mt-3">
                            {{ $activities->links() }}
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
                        <h5 class="modal-title">{{ $editingId ? 'Editar atividade' : 'Registrar atividade' }}</h5>
                        <button type="button" class="close" aria-label="Close" wire:click="closeModal">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="ac_type">Tipo</label>
                                    <select id="ac_type" class="form-control @error('activity_type') is-invalid @enderror" wire:model.defer="activity_type">
                                        @foreach ($types as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('activity_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="ac_title">Título</label>
                                    <input id="ac_title" type="text" class="form-control @error('title') is-invalid @enderror" wire:model.defer="title" autofocus>
                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="ac_subject_type">Relacionado a</label>
                                    <select id="ac_subject_type" class="form-control @error('subject_type') is-invalid @enderror" wire:model="subject_type">
                                        <option value="{{ \App\Models\User::class }}">Eu</option>
                                        <option value="{{ \App\Models\Account::class }}">Conta</option>
                                        <option value="{{ \App\Models\Contact::class }}">Contato</option>
                                        <option value="{{ \App\Models\Lead::class }}">Lead</option>
                                        <option value="{{ \App\Models\Opportunity::class }}">Oportunidade</option>
                                    </select>
                                    @error('subject_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="ac_subject_id">Registro</label>
                                    @if ($subject_type === \App\Models\User::class)
                                        <input id="ac_subject_id" type="text" class="form-control" value="Eu" disabled>
                                    @elseif ($subject_type === \App\Models\Account::class)
                                        <select id="ac_subject_id" class="form-control @error('subject_id') is-invalid @enderror" wire:model.defer="subject_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['accounts'] as $acc)
                                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($subject_type === \App\Models\Contact::class)
                                        <select id="ac_subject_id" class="form-control @error('subject_id') is-invalid @enderror" wire:model.defer="subject_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['contacts'] as $c)
                                                <option value="{{ $c->id }}">{{ trim($c->first_name.' '.$c->last_name) ?: $c->email }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($subject_type === \App\Models\Lead::class)
                                        <select id="ac_subject_id" class="form-control @error('subject_id') is-invalid @enderror" wire:model.defer="subject_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['leads'] as $l)
                                                <option value="{{ $l->id }}">{{ trim($l->first_name.' '.$l->last_name) ?: ($l->company ?: $l->email) }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($subject_type === \App\Models\Opportunity::class)
                                        <select id="ac_subject_id" class="form-control @error('subject_id') is-invalid @enderror" wire:model.defer="subject_id">
                                            <option value="">Selecione…</option>
                                            @foreach ($targets['opportunities'] as $o)
                                                <option value="{{ $o->id }}">{{ $o->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @error('subject_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="ac_desc">Descrição</label>
                                <textarea id="ac_desc" rows="4" class="form-control @error('description') is-invalid @enderror" wire:model.defer="description"></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="ac_start">Início</label>
                                    <input id="ac_start" type="datetime-local" class="form-control @error('starts_at') is-invalid @enderror" wire:model.defer="starts_at">
                                    @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="ac_end">Fim</label>
                                    <input id="ac_end" type="datetime-local" class="form-control @error('ends_at') is-invalid @enderror" wire:model.defer="ends_at">
                                    @error('ends_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
