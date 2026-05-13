<?php

namespace App\Livewire\Crm\Accounts;

use App\Models\Account;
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

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public ?string $website = null;
    public ?string $phone = null;
    public ?string $industry = null;
    public ?int $size = null;
    public ?string $street = null;
    public ?string $city = null;
    public ?string $state = null;
    public ?string $postal_code = null;
    public ?string $country = null;
    public string $tags = '';
    public array $custom = [];

    public function mount(): void
    {
        if (request()->boolean('create')) {
            $this->openCreate();
        }

        $editId = request('edit');
        if ($editId !== null && is_numeric($editId)) {
            $this->openEdit((int) $editId);
        }
    }

    public function updatedQ(): void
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
        $account = Account::query()->visibleTo(Auth::user())->with(['tags'])->findOrFail($id);

        $this->editingId = $account->id;
        $this->name = (string) $account->name;
        $this->website = $account->website;
        $this->phone = $account->phone;
        $this->industry = $account->industry;
        $this->size = $account->size;
        $this->street = $account->street;
        $this->city = $account->city;
        $this->state = $account->state;
        $this->postal_code = $account->postal_code;
        $this->country = $account->country;
        $this->tags = $account->tags->pluck('name')->implode(', ');

        $defs = $this->customFieldDefinitions();
        $values = CustomFieldValue::query()
            ->where('entity_type', Account::class)
            ->where('entity_id', $account->id)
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
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'industry' => ['nullable', 'string', 'max:120'],
            'size' => ['nullable', 'integer', 'min:0'],
            'street' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:120'],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $userId = Auth::id();
        $tagsRaw = (string) ($validated['tags'] ?? '');
        unset($validated['tags']);

        if ($this->editingId) {
            $account = Account::query()->visibleTo(Auth::user())->findOrFail($this->editingId);
            $account->fill($validated);
            $account->updated_by = $userId;
            $account->save();

            $this->syncTags($account, $tagsRaw);
            $this->syncCustomFields($account);

            session()->flash('success', 'Conta atualizada.');
            $this->dispatch('crm-notify', message: 'Conta atualizada.', type: 'success');
        } else {
            $account = new Account($validated);
            $account->owner_id = $userId;
            $account->created_by = $userId;
            $account->updated_by = $userId;
            $account->save();

            $this->syncTags($account, $tagsRaw);
            $this->syncCustomFields($account);

            session()->flash('success', 'Conta criada.');
            $this->dispatch('crm-notify', message: 'Conta criada.', type: 'success');
        }

        $this->closeModal();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        Account::query()->visibleTo(Auth::user())->findOrFail($id)->delete();
        session()->flash('success', 'Conta removida.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->website = null;
        $this->phone = null;
        $this->industry = null;
        $this->size = null;
        $this->street = null;
        $this->city = null;
        $this->state = null;
        $this->postal_code = null;
        $this->country = null;
        $this->tags = '';
        $this->custom = [];
        $this->resetValidation();
    }

    private function customFieldDefinitions()
    {
        return CustomFieldDefinition::query()
            ->where('entity_type', Account::class)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }

    private function syncTags(Account $account, string $raw): void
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

        $account->tags()->sync($tagIds);
    }

    private function syncCustomFields(Account $account): void
    {
        $defs = $this->customFieldDefinitions();

        foreach ($defs as $def) {
            $key = (string) $def->id;
            $value = $this->custom[$key] ?? null;

            $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);
            if ($isEmpty && ! $def->required) {
                CustomFieldValue::query()
                    ->where('definition_id', $def->id)
                    ->where('entity_type', Account::class)
                    ->where('entity_id', $account->id)
                    ->delete();
                continue;
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'definition_id' => $def->id,
                    'entity_type' => Account::class,
                    'entity_id' => $account->id,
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
        $query = Account::query()
            ->visibleTo(Auth::user())
            ->with(['tags:id,name'])
            ->orderBy('name');

        if (Str::length($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $query->where('name', 'like', $like);
        }

        return view('livewire.crm.accounts.index', [
            'accounts' => $query->paginate(12),
            'customFieldDefinitions' => $this->customFieldDefinitions(),
        ])->layoutData([
            'header' => 'Contas',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Contas'],
            ],
        ]);
    }
}
