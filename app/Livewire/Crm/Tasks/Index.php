<?php

namespace App\Livewire\Crm\Tasks;

use App\Models\Task;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Carbon;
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

    public const STATUSES = [
        'open' => 'Aberta',
        'in_progress' => 'Em andamento',
        'done' => 'Concluída',
    ];

    public const PRIORITIES = [
        'low' => 'Baixa',
        'medium' => 'Média',
        'high' => 'Alta',
    ];

    #[Url]
    public string $q = '';

    #[Url]
    public string $status = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $taskable_type = User::class;
    public ?int $taskable_id = null;

    public string $title = '';
    public ?string $description = null;
    public ?string $due_at = null;
    public string $priority = 'medium';
    public string $task_status = 'open';

    public function mount(): void
    {
        if (request()->boolean('create')) {
            $this->openCreate();
        }
    }

    public function updatedTaskableType(): void
    {
        $this->taskable_id = null;
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->taskable_type = User::class;
        $this->taskable_id = Auth::id();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $task = Task::query()->where('assigned_to', Auth::id())->findOrFail($id);

        $this->editingId = $task->id;
        $this->taskable_type = (string) $task->taskable_type;
        $this->taskable_id = (int) $task->taskable_id;
        $this->title = (string) $task->title;
        $this->description = $task->description;
        $this->due_at = $task->due_at?->format('Y-m-d\TH:i');
        $this->priority = (string) $task->priority;
        $this->task_status = (string) $task->status;

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'taskable_type' => ['required', 'string', 'in:'.implode(',', [
                User::class,
                Account::class,
                Contact::class,
                Lead::class,
                Opportunity::class,
            ])],
            'taskable_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'priority' => ['required', 'string', 'in:'.implode(',', array_keys(self::PRIORITIES))],
            'task_status' => ['required', 'string', 'in:'.implode(',', array_keys(self::STATUSES))],
        ]);

        $due = $validated['due_at'] ? Carbon::parse($validated['due_at']) : null;
        $isDone = $validated['task_status'] === 'done';

        $userId = Auth::id();
        $taskableType = $validated['taskable_type'];
        $taskableId = $validated['taskable_id'];

        if ($taskableType === User::class) {
            $taskableId = $userId;
        }

        $taskableExists = match ($taskableType) {
            User::class => $taskableId === $userId,
            Account::class => $taskableId ? Account::query()->visibleTo(Auth::user())->whereKey($taskableId)->exists() : false,
            Contact::class => $taskableId ? Contact::query()->visibleTo(Auth::user())->whereKey($taskableId)->exists() : false,
            Lead::class => $taskableId ? Lead::query()->visibleTo(Auth::user())->whereKey($taskableId)->exists() : false,
            Opportunity::class => $taskableId ? Opportunity::query()->visibleTo(Auth::user())->whereKey($taskableId)->exists() : false,
            default => false,
        };

        if (! $taskableExists) {
            $this->addError('taskable_id', 'Selecione um registro válido.');
            return;
        }

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_at' => $due,
            'priority' => $validated['priority'],
            'status' => $validated['task_status'],
            'completed_at' => $isDone ? now() : null,
        ];

        if ($this->editingId) {
            $task = Task::query()->where('assigned_to', $userId)->findOrFail($this->editingId);
            $task->fill($data);
            $task->taskable_type = $taskableType;
            $task->taskable_id = $taskableId;
            $task->save();
            session()->flash('success', 'Tarefa atualizada.');
        } else {
            $task = new Task($data);
            $task->taskable_type = $taskableType;
            $task->taskable_id = $taskableId;
            $task->assigned_to = $userId;
            $task->created_by = $userId;
            $task->save();
            session()->flash('success', 'Tarefa criada.');
        }

        $this->closeModal();
        $this->resetForm();
    }

    public function toggleDone(int $id): void
    {
        $userId = Auth::id();
        $task = Task::query()->where('assigned_to', $userId)->findOrFail($id);
        $done = $task->status !== 'done';
        $task->status = $done ? 'done' : 'open';
        $task->completed_at = $done ? now() : null;
        $task->save();
    }

    public function delete(int $id): void
    {
        Task::query()->where('assigned_to', Auth::id())->findOrFail($id)->delete();
        session()->flash('success', 'Tarefa removida.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->taskable_type = User::class;
        $this->taskable_id = null;
        $this->title = '';
        $this->description = null;
        $this->due_at = null;
        $this->priority = 'medium';
        $this->task_status = 'open';
        $this->resetValidation();
    }

    public function render()
    {
        $q = trim($this->q);

        $query = Task::query()
            ->where('assigned_to', Auth::id())
            ->with(['taskable'])
            ->orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderBy('due_at');

        if (Str::length($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $query->where('title', 'like', $like);
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return view('livewire.crm.tasks.index', [
            'tasks' => $query->paginate(12),
            'statuses' => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'targets' => [
                'accounts' => Account::query()->visibleTo(Auth::user())->orderBy('name')->limit(200)->get(['id', 'name']),
                'contacts' => Contact::query()->visibleTo(Auth::user())->orderBy('last_name')->limit(200)->get(['id', 'first_name', 'last_name', 'email']),
                'leads' => Lead::query()->visibleTo(Auth::user())->orderBy('updated_at', 'desc')->limit(200)->get(['id', 'first_name', 'last_name', 'company', 'email']),
                'opportunities' => Opportunity::query()->visibleTo(Auth::user())->orderBy('updated_at', 'desc')->limit(200)->get(['id', 'name']),
            ],
        ])->layoutData([
            'header' => 'Tarefas',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Tarefas'],
            ],
        ]);
    }
}
