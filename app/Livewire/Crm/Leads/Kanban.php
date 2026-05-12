<?php

namespace App\Livewire\Crm\Leads;

use App\Models\Account;
use App\Models\Contact;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use App\Models\Lead;
use App\Models\Tag;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Kanban extends Component
{
    public const STATUSES = [
        'new' => 'Novo',
        'contacted' => 'Contatado',
        'qualified' => 'Qualificado',
        'unqualified' => 'Não qualificado',
        'converted' => 'Convertido',
    ];

    #[Url]
    public string $q = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public ?string $first_name = null;
    public ?string $last_name = null;
    public ?string $company = null;
    public ?int $account_id = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $source = null;
    public string $lead_status = 'new';
    public string $tags = '';
    public array $custom = [];

    public function updatedQ(): void
    {
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $lead = Lead::query()->with(['tags'])->findOrFail($id);

        $this->editingId = $lead->id;
        $this->first_name = $lead->first_name;
        $this->last_name = $lead->last_name;
        $this->company = $lead->company;
        $this->account_id = $lead->account_id;
        $this->email = $lead->email;
        $this->phone = $lead->phone;
        $this->source = $lead->source;
        $this->lead_status = (string) $lead->status;
        $this->tags = $lead->tags->pluck('name')->implode(', ');

        $defs = $this->customFieldDefinitions();
        $values = CustomFieldValue::query()
            ->where('entity_type', Lead::class)
            ->where('entity_id', $lead->id)
            ->whereIn('definition_id', $defs->pluck('id')->all())
            ->get()
            ->keyBy('definition_id');

        $this->custom = [];
        foreach ($defs as $def) {
            $this->custom[(string) $def->id] = $values->get($def->id)?->value['v'] ?? null;
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:255'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:120'],
            'lead_status' => ['required', 'string', 'in:'.implode(',', array_keys(self::STATUSES))],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $data = $validated;
        $data['status'] = $data['lead_status'];
        unset($data['lead_status'], $data['tags']);

        $userId = Auth::id();

        if ($this->editingId) {
            $lead = Lead::query()->findOrFail($this->editingId);
            $lead->fill($data);
            $lead->updated_by = $userId;
            $lead->score = $lead->calculateScore();
            $lead->save();

            $this->syncTags($lead, $validated['tags'] ?? '');
            $this->syncCustomFields($lead);

            session()->flash('success', 'Lead atualizado.');
        } else {
            $lead = new Lead($data);
            $lead->owner_id = $userId;
            $lead->created_by = $userId;
            $lead->updated_by = $userId;
            $lead->score = $lead->calculateScore();
            $lead->save();

            $this->syncTags($lead, $validated['tags'] ?? '');
            $this->syncCustomFields($lead);

            session()->flash('success', 'Lead criado.');
        }

        $this->closeModal();
        $this->resetForm();
    }

    public function move(int $id, string $status): void
    {
        if (! array_key_exists($status, self::STATUSES)) {
            return;
        }

        $lead = Lead::query()->findOrFail($id);
        $lead->status = $status;
        $lead->updated_by = Auth::id();
        $lead->score = $lead->calculateScore();
        $lead->save();

        $this->dispatch('crm-notify', message: 'Lead movido para: '.(self::STATUSES[$status] ?? $status).'.', type: 'info');
    }

    public function convert(int $id): void
    {
        $lead = Lead::query()->findOrFail($id);

        if ($lead->status === 'converted' || $lead->converted_at) {
            session()->flash('status', 'Este lead já foi convertido.');
            return;
        }

        if ($lead->account_id) {
            $account = Account::query()->findOrFail($lead->account_id);
        } else {
            $accountName = trim((string) ($lead->company ?: $lead->display_name));
            if ($accountName === '') {
                $accountName = 'Cliente';
            }

            $account = new Account([
                'name' => $accountName,
                'phone' => $lead->phone,
            ]);
            $account->owner_id = Auth::id();
            $account->created_by = Auth::id();
            $account->updated_by = Auth::id();
            $account->save();

            $lead->account_id = $account->id;
        }

        $contact = new Contact([
            'account_id' => $account->id,
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'email' => $lead->email,
            'phone' => $lead->phone,
        ]);
        $contact->owner_id = Auth::id();
        $contact->created_by = Auth::id();
        $contact->updated_by = Auth::id();
        $contact->save();

        $lead->status = 'converted';
        $lead->converted_account_id = $account->id;
        $lead->converted_contact_id = $contact->id;
        $lead->converted_at = now();
        $lead->score = $lead->calculateScore();
        $lead->updated_by = Auth::id();
        $lead->save();

        session()->flash('success', 'Lead convertido para cliente (Conta + Contato).');
        $this->dispatch('crm-notify', message: 'Lead convertido. Tarefas iniciais criadas.', type: 'success');

        $userId = Auth::id();
        Task::query()->create([
            'taskable_type' => Account::class,
            'taskable_id' => $account->id,
            'title' => 'Onboarding do cliente',
            'description' => 'Revisar contexto do lead e definir próximos passos.',
            'due_at' => now()->addDay(),
            'status' => 'open',
            'priority' => 'high',
            'assigned_to' => $userId,
            'created_by' => $userId,
        ]);

        Task::query()->create([
            'taskable_type' => Account::class,
            'taskable_id' => $account->id,
            'title' => 'Agendar próxima interação',
            'description' => 'Agendar ligação/reunião de alinhamento com o cliente.',
            'due_at' => now()->addDays(3),
            'status' => 'open',
            'priority' => 'medium',
            'assigned_to' => $userId,
            'created_by' => $userId,
        ]);

        $this->redirectRoute('crm.accounts.show', ['account' => $account->id], navigate: true);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->first_name = null;
        $this->last_name = null;
        $this->company = null;
        $this->account_id = null;
        $this->email = null;
        $this->phone = null;
        $this->source = null;
        $this->lead_status = 'new';
        $this->tags = '';
        $this->custom = [];
        $this->resetValidation();
    }

    private function customFieldDefinitions()
    {
        return CustomFieldDefinition::query()
            ->where('entity_type', Lead::class)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }

    private function syncTags(Lead $lead, string $raw): void
    {
        $names = collect(preg_split('/[,;]/', $raw))
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn ($s) => $s !== '')
            ->unique()
            ->take(20)
            ->values();

        $tagIds = $names
            ->map(function (string $name) {
                $slug = Str::slug($name);

                return Tag::query()->firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'slug' => $slug]
                )->id;
            })
            ->all();

        $lead->tags()->sync($tagIds);
    }

    private function syncCustomFields(Lead $lead): void
    {
        $defs = $this->customFieldDefinitions();

        foreach ($defs as $def) {
            $key = (string) $def->id;
            $value = $this->custom[$key] ?? null;

            $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);
            if ($isEmpty && ! $def->required) {
                CustomFieldValue::query()
                    ->where('definition_id', $def->id)
                    ->where('entity_type', Lead::class)
                    ->where('entity_id', $lead->id)
                    ->delete();
                continue;
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'definition_id' => $def->id,
                    'entity_type' => Lead::class,
                    'entity_id' => $lead->id,
                ],
                [
                    'value' => ['v' => $value],
                ]
            );
        }
    }

    public function render()
    {
        $q = trim($this->q);

        $query = Lead::query()->with(['tags', 'account:id,name'])->orderBy('updated_at', 'desc');

        if (Str::length($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $query->where(function ($sub) use ($like) {
                $sub
                    ->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('company', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $leads = $query->get()->groupBy('status');

        return view('livewire.crm.leads.kanban', [
            'statuses' => self::STATUSES,
            'leadsByStatus' => $leads,
            'customFieldDefinitions' => $this->customFieldDefinitions(),
            'accountsForSelect' => Account::query()->orderBy('name')->limit(300)->get(['id', 'name']),
        ])->layoutData([
            'header' => 'Leads · Kanban',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Leads', 'url' => route('crm.leads.index')],
                ['label' => 'Kanban'],
            ],
        ]);
    }
}
