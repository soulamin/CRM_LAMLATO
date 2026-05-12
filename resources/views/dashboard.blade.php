<x-app-layout>
    <x-slot name="header">
        Visão geral
    </x-slot>

    @php
        $accountsCount = \App\Models\Account::count();
        $contactsCount = \App\Models\Contact::count();
        $leadsCount = \App\Models\Lead::count();
        $oppsCount = \App\Models\Opportunity::count();
        $openTasks = \App\Models\Task::where('assigned_to', auth()->id())->where('status', '!=', 'done')->count();

        $recentLeads = \App\Models\Lead::orderBy('updated_at', 'desc')->limit(5)->get();
        $recentOpps = \App\Models\Opportunity::with('account:id,name')->orderBy('updated_at', 'desc')->limit(5)->get();
    @endphp

    <div class="row">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="info-box">
                <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-building"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Contas</span>
                    <span class="info-box-number">{{ $accountsCount }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="info-box">
                <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-user-friends"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Contatos</span>
                    <span class="info-box-number">{{ $contactsCount }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="info-box">
                <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-user-tag"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Leads</span>
                    <span class="info-box-number">{{ $leadsCount }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="info-box">
                <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-bullseye"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Oportunidades</span>
                    <span class="info-box-number">{{ $oppsCount }}</span>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 1rem;">
                        <div>
                            <div class="h5 mb-1">Ações rápidas</div>
                            <div class="text-muted">Menos cliques para criar e registrar</div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: .5rem;">
                            <a href="{{ route('crm.leads.index', ['create' => 1]) }}" class="btn btn-primary">
                                <i class="fas fa-plus mr-1"></i> Lead
                            </a>
                            <a href="{{ route('crm.accounts.index', ['create' => 1]) }}" class="btn btn-outline-primary">
                                <i class="fas fa-plus mr-1"></i> Conta
                            </a>
                            <a href="{{ route('crm.opportunities.index', ['create' => 1]) }}" class="btn btn-outline-primary">
                                <i class="fas fa-plus mr-1"></i> Oportunidade
                            </a>
                            <a href="{{ route('crm.tasks.index', ['create' => 1]) }}" class="btn btn-outline-primary">
                                <i class="fas fa-check-circle mr-1"></i> Tarefa
                            </a>
                            <a href="{{ route('crm.activities.index', ['create' => 1]) }}" class="btn btn-outline-primary">
                                <i class="fas fa-stream mr-1"></i> Atividade
                            </a>
                            <a href="{{ route('crm.search') }}" class="btn btn-light">
                                <i class="fas fa-search mr-1"></i> Busca global
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header border-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-semibold">Leads recentes</span>
                        <a class="small" href="{{ route('crm.leads.index') }}">Ver tudo</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse ($recentLeads as $lead)
                            <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between" href="{{ route('crm.leads.index', ['q' => $lead->display_name]) }}">
                                <div>
                                    <div class="font-weight-semibold">{{ $lead->display_name }}</div>
                                    <div class="small text-muted">{{ $lead->status }}</div>
                                </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </a>
                        @empty
                            <div class="p-3 text-muted">Sem leads ainda.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header border-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-semibold">Oportunidades recentes</span>
                        <a class="small" href="{{ route('crm.opportunities.index') }}">Ver tudo</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse ($recentOpps as $opp)
                            <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between" href="{{ route('crm.opportunities.index', ['q' => $opp->name]) }}">
                                <div>
                                    <div class="font-weight-semibold">{{ $opp->name }}</div>
                                    <div class="small text-muted">{{ $opp->account?->name }} {{ $opp->amount ? '· R$ '.number_format((float) $opp->amount, 2, ',', '.') : '' }}</div>
                                </div>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </a>
                        @empty
                            <div class="p-3 text-muted">Sem oportunidades ainda.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="font-weight-semibold">Suas tarefas abertas</div>
                        <div class="text-muted small">Pendências atribuídas a você</div>
                    </div>
                    <div class="d-flex align-items-center" style="gap: .75rem;">
                        <div class="h4 mb-0">{{ $openTasks }}</div>
                        <a href="{{ route('crm.tasks.index') }}" class="btn btn-outline-primary btn-sm">Ver tarefas</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
