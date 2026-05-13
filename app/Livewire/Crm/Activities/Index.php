<?php

namespace App\Livewire\Crm\Activities;

use App\Models\Activity;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public const TYPES = [
        'note' => 'Nota',
        'call' => 'Ligação',
        'email' => 'Email',
        'meeting' => 'Reunião',
    ];

    #[Url]
    public string $type = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $subject_type = User::class;
    public ?int $subject_id = null;

    public string $activity_type = 'note';
    public ?string $title = null;
    public ?string $description = null;
    public ?string $starts_at = null;
    public ?string $ends_at = null;

    public function mount(): void
    {
        if (request()->boolean('create')) {
            $this->openCreate();
        }
    }

    public function updatedSubjectType(): void
    {
        $this->subject_id = null;
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->subject_type = User::class;
        $this->subject_id = Auth::id();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $activity = Activity::query()
            ->where('created_by', Auth::id())
            ->findOrFail($id);

        $this->editingId = $activity->id;
        $this->subject_type = (string) $activity->subject_type;
        $this->subject_id = (int) $activity->subject_id;
        $this->activity_type = (string) $activity->type;
        $this->title = $activity->title;
        $this->description = $activity->description;
        $this->starts_at = $activity->starts_at?->format('Y-m-d\TH:i');
        $this->ends_at = $activity->ends_at?->format('Y-m-d\TH:i');

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'subject_type' => ['required', 'string', 'in:'.implode(',', [
                User::class,
                Account::class,
                Contact::class,
                Lead::class,
                Opportunity::class,
            ])],
            'subject_id' => ['nullable', 'integer'],
            'activity_type' => ['required', 'string', 'in:'.implode(',', array_keys(self::TYPES))],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $starts = $validated['starts_at'] ? Carbon::parse($validated['starts_at']) : null;
        $ends = $validated['ends_at'] ? Carbon::parse($validated['ends_at']) : null;

        $data = [
            'type' => $validated['activity_type'],
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'starts_at' => $starts,
            'ends_at' => $ends,
        ];

        $userId = Auth::id();
        $subjectType = $validated['subject_type'];
        $subjectId = $validated['subject_id'];

        if ($subjectType === User::class) {
            $subjectId = $userId;
        }

        $subjectExists = match ($subjectType) {
            User::class => $subjectId === $userId,
            Account::class => $subjectId ? Account::query()->visibleTo(Auth::user())->whereKey($subjectId)->exists() : false,
            Contact::class => $subjectId ? Contact::query()->visibleTo(Auth::user())->whereKey($subjectId)->exists() : false,
            Lead::class => $subjectId ? Lead::query()->visibleTo(Auth::user())->whereKey($subjectId)->exists() : false,
            Opportunity::class => $subjectId ? Opportunity::query()->visibleTo(Auth::user())->whereKey($subjectId)->exists() : false,
            default => false,
        };

        if (! $subjectExists) {
            $this->addError('subject_id', 'Selecione um registro válido.');
            return;
        }

        if ($this->editingId) {
            $activity = Activity::query()->where('created_by', $userId)->findOrFail($this->editingId);
            $activity->fill($data);
            $activity->subject_type = $subjectType;
            $activity->subject_id = $subjectId;
            $activity->save();
            session()->flash('success', 'Atividade atualizada.');
            $this->dispatch('crm-notify', message: 'Interação atualizada.', type: 'success');
        } else {
            $activity = new Activity($data);
            $activity->subject_type = $subjectType;
            $activity->subject_id = $subjectId;
            $activity->created_by = $userId;
            $activity->save();
            session()->flash('success', 'Atividade registrada.');
            $this->dispatch('crm-notify', message: 'Interação registrada.', type: 'success');
        }

        if ($subjectType === Lead::class && $subjectId) {
            $lead = Lead::query()->visibleTo(Auth::user())->find($subjectId);
            if ($lead && ! in_array($lead->status, ['converted', 'unqualified'], true)) {
                if (in_array($validated['activity_type'], ['call', 'email'], true) && $lead->status === 'new') {
                    $lead->status = 'contacted';
                }

                if ($validated['activity_type'] === 'meeting' && in_array($lead->status, ['new', 'contacted'], true)) {
                    $lead->status = 'qualified';
                }

                $lead->score = $lead->calculateScore();
                $lead->updated_by = $userId;
                $lead->save();
            }
        }

        $this->closeModal();
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        Activity::query()->where('created_by', Auth::id())->findOrFail($id)->delete();
        session()->flash('success', 'Atividade removida.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->subject_type = User::class;
        $this->subject_id = null;
        $this->activity_type = 'note';
        $this->title = null;
        $this->description = null;
        $this->starts_at = null;
        $this->ends_at = null;
        $this->resetValidation();
    }

    public function render()
    {
        $query = Activity::query()
            ->where('created_by', Auth::id())
            ->with(['subject'])
            ->orderBy('created_at', 'desc');

        if ($this->type !== '') {
            $query->where('type', $this->type);
        }

        return view('livewire.crm.activities.index', [
            'activities' => $query->paginate(12),
            'types' => self::TYPES,
            'targets' => [
                'users' => collect([['id' => Auth::id(), 'name' => 'Eu']]),
                'accounts' => Account::query()->visibleTo(Auth::user())->orderBy('name')->limit(200)->get(['id', 'name']),
                'contacts' => Contact::query()->visibleTo(Auth::user())->orderBy('last_name')->limit(200)->get(['id', 'first_name', 'last_name', 'email']),
                'leads' => Lead::query()->visibleTo(Auth::user())->orderBy('updated_at', 'desc')->limit(200)->get(['id', 'first_name', 'last_name', 'company', 'email']),
                'opportunities' => Opportunity::query()->visibleTo(Auth::user())->orderBy('updated_at', 'desc')->limit(200)->get(['id', 'name']),
            ],
        ])->layoutData([
            'header' => 'Atividades',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Atividades'],
            ],
        ]);
    }
}
