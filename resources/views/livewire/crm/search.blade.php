<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                        <div class="mb-3 mb-md-0">
                            <div class="h4 mb-1">Busca global</div>
                            <div class="text-muted">Contas, contatos, leads e oportunidades</div>
                        </div>
                        <div class="w-100" style="max-width: 520px;">
                            <div class="input-group">
                                <input wire:model.live.debounce.250ms="q" type="search" class="form-control" placeholder="Digite para buscar…">
                                <div class="input-group-append">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                </div>
                            </div>
                            <div class="text-muted small mt-1">Mínimo: 2 caracteres</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" wire:loading.delay>
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="skeleton" style="height: 18px; width: 140px;"></div>
                    <div class="skeleton mt-3" style="height: 14px; width: 90%;"></div>
                    <div class="skeleton mt-2" style="height: 14px; width: 75%;"></div>
                    <div class="skeleton mt-2" style="height: 14px; width: 82%;"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="skeleton" style="height: 18px; width: 140px;"></div>
                    <div class="skeleton mt-3" style="height: 14px; width: 88%;"></div>
                    <div class="skeleton mt-2" style="height: 14px; width: 80%;"></div>
                    <div class="skeleton mt-2" style="height: 14px; width: 70%;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" wire:loading.remove>
        @php
            $hasQuery = strlen($q) >= 2;
        @endphp

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header border-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-semibold">Contas</span>
                        <a href="{{ route('crm.accounts.index') }}" class="small">Ver lista</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if (! $hasQuery)
                        <div class="p-3 text-muted">Digite algo para buscar.</div>
                    @elseif ($results['accounts']->isEmpty())
                        <div class="p-3 text-muted">Nenhuma conta encontrada.</div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($results['accounts'] as $item)
                                <a href="{{ route('crm.accounts.show', ['account' => $item->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
                                    <span>{{ $item->name }}</span>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header border-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-semibold">Contatos</span>
                        <a href="{{ route('crm.contacts.index') }}" class="small">Ver lista</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if (! $hasQuery)
                        <div class="p-3 text-muted">Digite algo para buscar.</div>
                    @elseif ($results['contacts']->isEmpty())
                        <div class="p-3 text-muted">Nenhum contato encontrado.</div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($results['contacts'] as $item)
                                <a href="{{ route('crm.contacts.index', ['q' => $item->display_name]) }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
                                    <div>
                                        <div>{{ $item->display_name }}</div>
                                        @if ($item->email)
                                            <div class="small text-muted">{{ $item->email }}</div>
                                        @endif
                                    </div>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header border-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-semibold">Leads</span>
                        <a href="{{ route('crm.leads.index') }}" class="small">Ver lista</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if (! $hasQuery)
                        <div class="p-3 text-muted">Digite algo para buscar.</div>
                    @elseif ($results['leads']->isEmpty())
                        <div class="p-3 text-muted">Nenhum lead encontrado.</div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($results['leads'] as $item)
                                <a href="{{ route('crm.leads.show', ['lead' => $item->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
                                    <div>
                                        <div>{{ $item->display_name }}</div>
                                        <div class="small text-muted">{{ $item->status }}</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header border-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-semibold">Oportunidades</span>
                        <a href="{{ route('crm.opportunities.index') }}" class="small">Ver lista</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if (! $hasQuery)
                        <div class="p-3 text-muted">Digite algo para buscar.</div>
                    @elseif ($results['opportunities']->isEmpty())
                        <div class="p-3 text-muted">Nenhuma oportunidade encontrada.</div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($results['opportunities'] as $item)
                                <a href="{{ route('crm.opportunities.show', ['opportunity' => $item->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between">
                                    <div>
                                        <div>{{ $item->name }}</div>
                                        <div class="small text-muted">{{ $item->stage }} @if($item->amount) · R$ {{ number_format((float) $item->amount, 2, ',', '.') }} @endif</div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
