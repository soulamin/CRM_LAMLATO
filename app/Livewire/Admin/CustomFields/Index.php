<?php

namespace App\Livewire\Admin\CustomFields;

use App\Models\Account;
use App\Models\Contact;
use App\Models\CustomFieldDefinition;
use App\Models\Lead;
use App\Models\Opportunity;
use Illuminate\Validation\Rule;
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
    public string $entity = 'lead';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $key = '';
    public string $label = '';
    public string $type = 'text';
    public bool $required = false;
    public bool $active = true;
    public int $sort_order = 0;
    public string $options_raw = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('custom_fields.manage'), 403);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedEntity(): void
    {
        $this->resetPage();
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $def = $this->query()->findOrFail($id);

        $this->editingId = $def->id;
        $this->key = $def->key;
        $this->label = $def->label;
        $this->type = $def->type;
        $this->required = (bool) $def->required;
        $this->active = (bool) $def->active;
        $this->sort_order = (int) $def->sort_order;
        $this->options_raw = collect((array) ($def->options['values'] ?? []))->implode(', ');

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $entityType = $this->entityType();

        $validated = $this->validate([
            'key' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique(CustomFieldDefinition::class)->where(fn ($q) => $q->where('entity_type', $entityType))->ignore($this->editingId),
            ],
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', Rule::in(CustomFieldDefinition::TYPES)],
            'required' => ['boolean'],
            'active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:10000'],
            'options_raw' => ['nullable', 'string', 'max:1000'],
        ]);

        $values = collect(preg_split('/[,;]/', (string) ($validated['options_raw'] ?? '')))
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn ($s) => $s !== '')
            ->unique()
            ->take(200)
            ->values()
            ->all();

        $options = null;
        if ($validated['type'] === 'select') {
            $options = ['values' => $values];
        }

        $def = $this->editingId
            ? $this->query()->findOrFail($this->editingId)
            : new CustomFieldDefinition();

        $def->entity_type = $entityType;
        $def->key = $validated['key'];
        $def->label = $validated['label'];
        $def->type = $validated['type'];
        $def->required = (bool) $validated['required'];
        $def->active = (bool) $validated['active'];
        $def->sort_order = (int) $validated['sort_order'];
        $def->options = $options;
        $def->save();

        session()->flash('success', $this->editingId ? 'Campo atualizado.' : 'Campo criado.');
        $this->closeModal();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $def = $this->query()->findOrFail($id);
        $def->delete();
        session()->flash('success', 'Campo removido.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->key = '';
        $this->label = '';
        $this->type = 'text';
        $this->required = false;
        $this->active = true;
        $this->sort_order = 0;
        $this->options_raw = '';
        $this->resetValidation();
    }

    private function query()
    {
        return CustomFieldDefinition::query()->where('entity_type', $this->entityType());
    }

    private function entityType(): string
    {
        return match ($this->entity) {
            'account' => Account::class,
            'contact' => Contact::class,
            'opportunity' => Opportunity::class,
            default => Lead::class,
        };
    }

    private function entityLabel(): string
    {
        return match ($this->entity) {
            'account' => 'Contas',
            'contact' => 'Contatos',
            'opportunity' => 'Oportunidades',
            default => 'Leads',
        };
    }

    public function render()
    {
        $query = $this->query()->orderBy('sort_order')->orderBy('label');

        $q = trim($this->q);
        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('label', 'like', $like)->orWhere('key', 'like', $like);
            });
        }

        return view('livewire.admin.custom-fields.index', [
            'definitions' => $query->paginate(12),
            'types' => CustomFieldDefinition::TYPES,
            'entities' => [
                'lead' => 'Leads',
                'account' => 'Contas',
                'contact' => 'Contatos',
                'opportunity' => 'Oportunidades',
            ],
            'entityLabel' => $this->entityLabel(),
        ])->layoutData(['header' => 'Campos personalizados · '.$this->entityLabel()]);
    }
}
