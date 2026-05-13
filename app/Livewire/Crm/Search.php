<?php

namespace App\Livewire\Crm;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Search extends Component
{
    #[Url]
    public string $q = '';

    public function updatedQ(): void
    {
    }

    public function render()
    {
        $q = trim($this->q);

        $results = [
            'accounts' => collect(),
            'contacts' => collect(),
            'leads' => collect(),
            'opportunities' => collect(),
        ];

        if (Str::length($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';

            $results['accounts'] = Account::query()
                ->visibleTo(Auth::user())
                ->select(['id', 'name'])
                ->where('name', 'like', $like)
                ->orderBy('name')
                ->limit(8)
                ->get();

            $results['contacts'] = Contact::query()
                ->visibleTo(Auth::user())
                ->select(['id', 'first_name', 'last_name', 'email'])
                ->where(function ($query) use ($like) {
                    $query
                        ->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->orderBy('last_name')
                ->limit(8)
                ->get();

            $results['leads'] = Lead::query()
                ->visibleTo(Auth::user())
                ->select(['id', 'first_name', 'last_name', 'company', 'email', 'status'])
                ->where(function ($query) use ($like) {
                    $query
                        ->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('company', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->orderBy('updated_at', 'desc')
                ->limit(8)
                ->get();

            $results['opportunities'] = Opportunity::query()
                ->visibleTo(Auth::user())
                ->select(['id', 'name', 'amount', 'stage'])
                ->where('name', 'like', $like)
                ->orderBy('updated_at', 'desc')
                ->limit(8)
                ->get();
        }

        return view('livewire.crm.search', [
            'q' => $q,
            'results' => $results,
        ])->layoutData([
            'header' => 'Busca',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Busca'],
            ],
        ]);
    }
}
