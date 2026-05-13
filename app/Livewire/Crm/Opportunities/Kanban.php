<?php

namespace App\Livewire\Crm\Opportunities;

use App\Models\Account;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use App\Models\Opportunity;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Kanban extends Component
{
    #[Url]
    public string $q = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public ?int $account_id = null;
    public ?string $amount = null;
    public ?int $probability = null;
    public ?string $close_date = null;
    public string $opportunity_stage = 'prospecting';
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
        $opportunity = Opportunity::query()->visibleTo(Auth::user())->with(['tags'])->findOrFail($id);

        $this->editingId = $opportunity->id;
        $this->name = (string) $opportunity->name;
        $this->account_id = $opportunity->account_id;
        $this->amount = $opportunity->amount !== null ? (string) $opportunity->amount : null;
        $this->probability = $opportunity->probability;
        $this->close_date = $opportunity->close_date?->toDateString();
        $this->opportunity_stage = (string) $opportunity->stage;
        $this->tags = $opportunity->tags->pluck('name')->implode(', ');

        $defs = $this->customFieldDefinitions();
        $values = CustomFieldValue::query()
            ->where('entity_type', Opportunity::class)
            ->where('entity_id', $opportunity->id)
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
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'probability' => ['nullable', 'integer', 'min:0', 'max:100'],
            'close_date' => ['nullable', 'date'],
            'opportunity_stage' => ['required', 'string', 'in:'.implode(',', array_keys(Opportunity::STAGES))],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $tagsRaw = $validated['tags'] ?? '';

        $data = $validated;
        $data['stage'] = $data['opportunity_stage'];
        unset($data['opportunity_stage'], $data['tags']);

        $userId = Auth::id();

        $accountId = (int) $validated['account_id'];
        $accountVisible = Account::query()->visibleTo(Auth::user())->whereKey($accountId)->exists();
        if (! $accountVisible) {
            $this->addError('account_id', 'Selecione uma conta válida.');
            return;
        }

        if ($this->editingId) {
            $opportunity = Opportunity::query()->visibleTo(Auth::user())->findOrFail($this->editingId);
            $opportunity->fill($data);
            $opportunity->updated_by = $userId;
            $opportunity->normalizeStageAttributes();
            $opportunity->save();

            $this->syncTags($opportunity, $tagsRaw);
            $this->syncCustomFields($opportunity);

            session()->flash('success', 'Oportunidade atualizada.');
            $this->dispatch('crm-notify', message: 'Oportunidade atualizada.', type: 'success');
        } else {
            $opportunity = new Opportunity($data);
            $opportunity->owner_id = $userId;
            $opportunity->created_by = $userId;
            $opportunity->updated_by = $userId;
            $opportunity->normalizeStageAttributes();
            $opportunity->save();

            $this->syncTags($opportunity, $tagsRaw);
            $this->syncCustomFields($opportunity);

            session()->flash('success', 'Oportunidade criada.');
            $this->dispatch('crm-notify', message: 'Oportunidade criada.', type: 'success');
        }

        $this->closeModal();
        $this->resetForm();
    }

    public function move(int $id, string $stage): void
    {
        if (! array_key_exists($stage, Opportunity::STAGES)) {
            return;
        }

        $opportunity = Opportunity::query()->visibleTo(Auth::user())->findOrFail($id);
        $opportunity->stage = $stage;
        $opportunity->updated_by = Auth::id();
        $opportunity->normalizeStageAttributes();
        $opportunity->save();

        $this->dispatch('crm-notify', message: 'Oportunidade movida para: '.(Opportunity::STAGES[$stage] ?? $stage).'.', type: 'info');
    }

    public function delete(int $id): void
    {
        Opportunity::query()->visibleTo(Auth::user())->findOrFail($id)->delete();
        session()->flash('success', 'Oportunidade removida.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->account_id = null;
        $this->amount = null;
        $this->probability = null;
        $this->close_date = null;
        $this->opportunity_stage = 'prospecting';
        $this->tags = '';
        $this->custom = [];
        $this->resetValidation();
    }

    private function customFieldDefinitions()
    {
        return CustomFieldDefinition::query()
            ->where('entity_type', Opportunity::class)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
    }

    private function syncTags(Opportunity $opportunity, string $raw): void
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

        $opportunity->tags()->sync($tagIds);
    }

    private function syncCustomFields(Opportunity $opportunity): void
    {
        $defs = $this->customFieldDefinitions();

        foreach ($defs as $def) {
            $key = (string) $def->id;
            $value = $this->custom[$key] ?? null;

            $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);
            if ($isEmpty && ! $def->required) {
                CustomFieldValue::query()
                    ->where('definition_id', $def->id)
                    ->where('entity_type', Opportunity::class)
                    ->where('entity_id', $opportunity->id)
                    ->delete();
                continue;
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'definition_id' => $def->id,
                    'entity_type' => Opportunity::class,
                    'entity_id' => $opportunity->id,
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

        $baseQuery = Opportunity::query()
            ->visibleTo(Auth::user())
            ->with(['account:id,name'])
            ->with(['tags:id,name'])
            ->orderBy('updated_at', 'desc');

        if (Str::length($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $baseQuery->where('name', 'like', $like);
        }

        $columns = [];
        foreach (array_keys(Opportunity::STAGES) as $stage) {
            $columns[$stage] = (clone $baseQuery)
                ->where('stage', $stage)
                ->limit(60)
                ->get();
        }

        $pipeline = Opportunity::query()
            ->visibleTo(Auth::user())
            ->selectRaw('stage, COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('stage')
            ->get()
            ->keyBy('stage');

        return view('livewire.crm.opportunities.kanban', [
            'columns' => $columns,
            'stages' => Opportunity::STAGES,
            'pipeline' => $pipeline,
            'accountsForSelect' => Account::query()->visibleTo(Auth::user())->orderBy('name')->limit(200)->get(['id', 'name']),
            'customFieldDefinitions' => $this->customFieldDefinitions(),
        ])->layoutData([
            'header' => 'Oportunidades · Kanban',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Oportunidades', 'url' => route('crm.opportunities.index')],
                ['label' => 'Kanban'],
            ],
        ]);
    }
}
