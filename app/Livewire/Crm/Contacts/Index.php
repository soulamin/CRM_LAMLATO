<?php

namespace App\Livewire\Crm\Contacts;

use App\Models\Account;
use App\Models\Contact;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $accountFilter = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public ?int $account_id = null;
    public ?string $first_name = null;
    public ?string $last_name = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $title = null;
    public string $tags = '';
    public array $custom = [];

    public function mount(): void
    {
        if (request()->boolean('create')) {
            $this->openCreate();
        }

        $accountId = request('account_id');
        if ($accountId !== null && is_numeric($accountId)) {
            $this->account_id = (int) $accountId;
        }
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedAccountFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $contact = Contact::query()->visibleTo(Auth::user())->with(['tags'])->findOrFail($id);

        $this->editingId = $contact->id;
        $this->account_id = $contact->account_id;
        $this->first_name = $contact->first_name;
        $this->last_name = $contact->last_name;
        $this->email = $contact->email;
        $this->phone = $contact->phone;
        $this->title = $contact->title;
        $this->tags = $contact->tags->pluck('name')->implode(', ');

        $defs = $this->customFieldDefinitions();
        $values = CustomFieldValue::query()
            ->where('entity_type', Contact::class)
            ->where('entity_id', $contact->id)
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
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'title' => ['nullable', 'string', 'max:120'],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $userId = Auth::id();
        $tagsRaw = (string) ($validated['tags'] ?? '');
        unset($validated['tags']);

        if (($validated['account_id'] ?? null) !== null) {
            $accountId = (int) $validated['account_id'];
            $accountVisible = Account::query()->visibleTo(Auth::user())->whereKey($accountId)->exists();
            if (! $accountVisible) {
                $this->addError('account_id', 'Selecione uma conta válida.');
                return;
            }
        }

        if ($this->editingId) {
            $contact = Contact::query()->visibleTo(Auth::user())->findOrFail($this->editingId);
            $contact->fill($validated);
            $contact->updated_by = $userId;
            $contact->save();

            $this->syncTags($contact, $tagsRaw);
            $this->syncCustomFields($contact);

            session()->flash('success', 'Contato atualizado.');
            $this->dispatch('crm-notify', message: 'Contato atualizado.', type: 'success');
        } else {
            $contact = new Contact($validated);
            $contact->owner_id = $userId;
            $contact->created_by = $userId;
            $contact->updated_by = $userId;
            $contact->save();

            $this->syncTags($contact, $tagsRaw);
            $this->syncCustomFields($contact);

            session()->flash('success', 'Contato criado.');
            $this->dispatch('crm-notify', message: 'Contato criado.', type: 'success');
        }

        $this->closeModal();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        Contact::query()->visibleTo(Auth::user())->findOrFail($id)->delete();
        session()->flash('success', 'Contato removido.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->account_id = null;
        $this->first_name = null;
        $this->last_name = null;
        $this->email = null;
        $this->phone = null;
        $this->title = null;
        $this->tags = '';
        $this->custom = [];
        $this->resetValidation();
    }

    private function customFieldDefinitions()
    {
        return CustomFieldDefinition::query()
            ->where('entity_type', Contact::class)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }

    private function syncTags(Contact $contact, string $raw): void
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

        $contact->tags()->sync($tagIds);
    }

    private function syncCustomFields(Contact $contact): void
    {
        $defs = $this->customFieldDefinitions();

        foreach ($defs as $def) {
            $key = (string) $def->id;
            $value = $this->custom[$key] ?? null;

            $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);
            if ($isEmpty && ! $def->required) {
                CustomFieldValue::query()
                    ->where('definition_id', $def->id)
                    ->where('entity_type', Contact::class)
                    ->where('entity_id', $contact->id)
                    ->delete();
                continue;
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'definition_id' => $def->id,
                    'entity_type' => Contact::class,
                    'entity_id' => $contact->id,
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

        $query = Contact::query()
            ->visibleTo(Auth::user())
            ->with(['account:id,name'])
            ->with(['tags:id,name'])
            ->orderBy('last_name')
            ->orderBy('first_name');

        if ($this->accountFilter !== '' && is_numeric($this->accountFilter)) {
            $query->where('account_id', (int) $this->accountFilter);
        }

        if (Str::length($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $query->where(function ($sub) use ($like) {
                $sub
                    ->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        return view('livewire.crm.contacts.index', [
            'contacts' => $query->paginate(12),
            'accountsForSelect' => Account::query()->visibleTo(Auth::user())->orderBy('name')->limit(200)->get(['id', 'name']),
            'customFieldDefinitions' => $this->customFieldDefinitions(),
        ])->layoutData([
            'header' => 'Contatos',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Contatos'],
            ],
        ]);
    }
}
