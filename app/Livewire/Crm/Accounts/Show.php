<?php

namespace App\Livewire\Crm\Accounts;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Note;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public const ACTIVITY_TYPES = [
        'note' => 'Nota',
        'call' => 'Ligação',
        'email' => 'Email',
        'meeting' => 'Reunião',
    ];

    public const TASK_PRIORITIES = [
        'low' => 'Baixa',
        'medium' => 'Média',
        'high' => 'Alta',
    ];

    public Account $account;

    public int $timelineLimit = 20;

    public bool $showActivityModal = false;
    public bool $showTaskModal = false;
    public bool $showNoteModal = false;

    public string $activity_type = 'note';
    public ?string $activity_title = null;
    public ?string $activity_description = null;
    public ?string $activity_starts_at = null;
    public ?string $activity_ends_at = null;

    public string $task_title = '';
    public ?string $task_description = null;
    public ?string $task_due_at = null;
    public string $task_priority = 'medium';

    public string $note_body = '';

    public function mount(Account $account): void
    {
        $this->account = Account::query()
            ->visibleTo(Auth::user())
            ->findOrFail($account->id);
    }

    public function loadMoreTimeline(): void
    {
        $this->timelineLimit += 20;
    }

    public function openActivity(): void
    {
        $this->resetActivityForm();
        $this->showActivityModal = true;
    }

    public function openTask(): void
    {
        $this->resetTaskForm();
        $this->showTaskModal = true;
    }

    public function openNote(): void
    {
        $this->resetNoteForm();
        $this->showNoteModal = true;
    }

    public function closeModals(): void
    {
        $this->showActivityModal = false;
        $this->showTaskModal = false;
        $this->showNoteModal = false;
    }

    public function saveActivity(): void
    {
        $validated = $this->validate([
            'activity_type' => ['required', 'string', 'in:'.implode(',', array_keys(self::ACTIVITY_TYPES))],
            'activity_title' => ['nullable', 'string', 'max:255'],
            'activity_description' => ['nullable', 'string'],
            'activity_starts_at' => ['nullable', 'date'],
            'activity_ends_at' => ['nullable', 'date'],
        ]);

        $starts = $validated['activity_starts_at'] ? Carbon::parse($validated['activity_starts_at']) : null;
        $ends = $validated['activity_ends_at'] ? Carbon::parse($validated['activity_ends_at']) : null;

        $activity = new Activity([
            'type' => $validated['activity_type'],
            'title' => $validated['activity_title'] ?? null,
            'description' => $validated['activity_description'] ?? null,
            'starts_at' => $starts,
            'ends_at' => $ends,
        ]);

        $activity->subject_type = Account::class;
        $activity->subject_id = $this->account->id;
        $activity->created_by = Auth::id();
        $activity->save();

        session()->flash('success', 'Interação registrada.');
        $this->dispatch('crm-notify', message: 'Interação registrada.', type: 'success');

        $this->closeModals();
        $this->resetActivityForm();
    }

    public function saveTask(): void
    {
        $validated = $this->validate([
            'task_title' => ['required', 'string', 'max:255'],
            'task_description' => ['nullable', 'string'],
            'task_due_at' => ['nullable', 'date'],
            'task_priority' => ['required', 'string', 'in:'.implode(',', array_keys(self::TASK_PRIORITIES))],
        ]);

        $task = new Task([
            'title' => $validated['task_title'],
            'description' => $validated['task_description'] ?? null,
            'due_at' => $validated['task_due_at'] ? Carbon::parse($validated['task_due_at']) : null,
            'priority' => $validated['task_priority'],
            'status' => 'open',
        ]);

        $userId = Auth::id();
        $task->taskable_type = Account::class;
        $task->taskable_id = $this->account->id;
        $task->assigned_to = $userId;
        $task->created_by = $userId;
        $task->save();

        session()->flash('success', 'Tarefa criada.');
        $this->dispatch('crm-notify', message: 'Tarefa criada.', type: 'success');

        $this->closeModals();
        $this->resetTaskForm();
    }

    public function saveNote(): void
    {
        $validated = $this->validate([
            'note_body' => ['required', 'string'],
        ]);

        $note = new Note([
            'body' => $validated['note_body'],
        ]);

        $note->noteable_type = Account::class;
        $note->noteable_id = $this->account->id;
        $note->created_by = Auth::id();
        $note->save();

        session()->flash('success', 'Comentário adicionado.');
        $this->dispatch('crm-notify', message: 'Comentário adicionado.', type: 'success');

        $this->closeModals();
        $this->resetNoteForm();
    }

    public function toggleTaskDone(int $id): void
    {
        $userId = Auth::id();
        $task = Task::query()
            ->where('taskable_type', Account::class)
            ->where('taskable_id', $this->account->id)
            ->where('assigned_to', $userId)
            ->findOrFail($id);

        $done = $task->status !== 'done';
        $task->status = $done ? 'done' : 'open';
        $task->completed_at = $done ? now() : null;
        $task->save();
    }

    public function deleteActivity(int $id): void
    {
        Activity::query()
            ->where('subject_type', Account::class)
            ->where('subject_id', $this->account->id)
            ->where('created_by', Auth::id())
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Interação removida.');
    }

    public function deleteTask(int $id): void
    {
        Task::query()
            ->where('taskable_type', Account::class)
            ->where('taskable_id', $this->account->id)
            ->where('assigned_to', Auth::id())
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Tarefa removida.');
    }

    public function deleteNote(int $id): void
    {
        Note::query()
            ->where('noteable_type', Account::class)
            ->where('noteable_id', $this->account->id)
            ->where('created_by', Auth::id())
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Nota removida.');
    }

    private function resetActivityForm(): void
    {
        $this->activity_type = 'note';
        $this->activity_title = null;
        $this->activity_description = null;
        $this->activity_starts_at = null;
        $this->activity_ends_at = null;
        $this->resetValidation();
    }

    private function resetTaskForm(): void
    {
        $this->task_title = '';
        $this->task_description = null;
        $this->task_due_at = null;
        $this->task_priority = 'medium';
        $this->resetValidation();
    }

    private function resetNoteForm(): void
    {
        $this->note_body = '';
        $this->resetValidation();
    }

    public function render()
    {
        $account = $this->account->loadCount([
            'contacts',
            'opportunities',
            'leads',
            'activities',
            'tasks',
            'notes',
        ]);

        $contacts = $this->account->contacts()
            ->orderBy('updated_at', 'desc')
            ->limit(8)
            ->get(['id', 'first_name', 'last_name', 'email', 'phone', 'title', 'account_id']);

        $opportunities = $this->account->opportunities()
            ->orderBy('updated_at', 'desc')
            ->limit(8)
            ->get(['id', 'name', 'amount', 'stage', 'close_date', 'account_id']);

        $leads = $this->account->leads()
            ->orderBy('updated_at', 'desc')
            ->limit(8)
            ->get(['id', 'first_name', 'last_name', 'company', 'email', 'status', 'score', 'account_id']);

        $limit = $this->timelineLimit;

        $activities = Activity::query()
            ->where('subject_type', Account::class)
            ->where('subject_id', $this->account->id)
            ->with(['createdBy:id,name'])
            ->orderByDesc('starts_at')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $tasks = Task::query()
            ->where('taskable_type', Account::class)
            ->where('taskable_id', $this->account->id)
            ->with(['assignedTo:id,name', 'createdBy:id,name'])
            ->orderByDesc('due_at')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $notes = Note::query()
            ->where('noteable_type', Account::class)
            ->where('noteable_id', $this->account->id)
            ->with(['createdBy:id,name'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        $userId = Auth::id();

        $timeline = collect()
            ->merge($activities->map(function (Activity $a) use ($userId) {
                return [
                    'kind' => 'activity',
                    'id' => $a->id,
                    'at' => $a->starts_at ?? $a->created_at,
                    'type' => $a->type,
                    'title' => $a->title,
                    'body' => $a->description,
                    'user' => $a->createdBy?->name,
                    'can_delete' => (int) $a->created_by === (int) $userId,
                ];
            }))
            ->merge($tasks->map(function (Task $t) use ($userId) {
                return [
                    'kind' => 'task',
                    'id' => $t->id,
                    'at' => $t->due_at ?? $t->created_at,
                    'title' => $t->title,
                    'body' => $t->description,
                    'priority' => $t->priority,
                    'status' => $t->status,
                    'assigned_to' => $t->assignedTo?->name,
                    'can_toggle' => (int) $t->assigned_to === (int) $userId,
                    'can_delete' => (int) $t->assigned_to === (int) $userId,
                ];
            }))
            ->merge($notes->map(function (Note $n) use ($userId) {
                return [
                    'kind' => 'note',
                    'id' => $n->id,
                    'at' => $n->created_at,
                    'body' => $n->body,
                    'user' => $n->createdBy?->name,
                    'can_delete' => (int) $n->created_by === (int) $userId,
                ];
            }))
            ->sortByDesc('at')
            ->values()
            ->take($limit);

        return view('livewire.crm.accounts.show', [
            'account' => $account,
            'contacts' => $contacts,
            'opportunities' => $opportunities,
            'leads' => $leads,
            'timeline' => $timeline,
            'activityTypes' => self::ACTIVITY_TYPES,
            'taskPriorities' => self::TASK_PRIORITIES,
        ])->layoutData([
            'header' => $this->account->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Contas', 'url' => route('crm.accounts.index')],
                ['label' => $this->account->name],
            ],
        ]);
    }
}
