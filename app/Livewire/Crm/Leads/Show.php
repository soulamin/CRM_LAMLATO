<?php

namespace App\Livewire\Crm\Leads;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\Note;
use App\Models\Task;
use App\Services\Crm\LeadConversionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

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

    public Lead $lead;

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

    public function mount(Lead $lead): void
    {
        $this->lead = Lead::query()
            ->visibleTo(Auth::user())
            ->findOrFail($lead->id);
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

        $activity->subject_type = Lead::class;
        $activity->subject_id = $this->lead->id;
        $activity->created_by = Auth::id();
        $activity->save();

        $lead = Lead::query()->visibleTo(Auth::user())->find($this->lead->id);
        if ($lead && ! in_array($lead->status, ['converted', 'unqualified'], true)) {
            if (in_array($validated['activity_type'], ['call', 'email'], true) && $lead->status === 'new') {
                $lead->status = 'contacted';
            }

            if ($validated['activity_type'] === 'meeting' && in_array($lead->status, ['new', 'contacted'], true)) {
                $lead->status = 'qualified';
            }

            $lead->score = $lead->calculateScore();
            $lead->updated_by = Auth::id();
            $lead->save();
        }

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
        $task->taskable_type = Lead::class;
        $task->taskable_id = $this->lead->id;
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

        $note->noteable_type = Lead::class;
        $note->noteable_id = $this->lead->id;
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
            ->where('taskable_type', Lead::class)
            ->where('taskable_id', $this->lead->id)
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
            ->where('subject_type', Lead::class)
            ->where('subject_id', $this->lead->id)
            ->where('created_by', Auth::id())
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Interação removida.');
    }

    public function deleteTask(int $id): void
    {
        Task::query()
            ->where('taskable_type', Lead::class)
            ->where('taskable_id', $this->lead->id)
            ->where('assigned_to', Auth::id())
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Tarefa removida.');
    }

    public function deleteNote(int $id): void
    {
        Note::query()
            ->where('noteable_type', Lead::class)
            ->where('noteable_id', $this->lead->id)
            ->where('created_by', Auth::id())
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Comentário removido.');
    }

    public function convert(bool $withOpportunity = false): void
    {
        $lead = Lead::query()->visibleTo(Auth::user())->findOrFail($this->lead->id);

        try {
            $result = app(LeadConversionService::class)->convert($lead, $withOpportunity);
        } catch (RuntimeException $e) {
            session()->flash('status', $e->getMessage());
            return;
        }

        $message = $withOpportunity
            ? 'Lead convertido. Conta, contato e oportunidade criados.'
            : 'Lead convertido. Conta e contato criados.';

        session()->flash('success', $message);
        $this->dispatch('crm-notify', message: $message, type: 'success');

        $this->redirectRoute('crm.accounts.show', ['account' => $result->account->id], navigate: true);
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
        $lead = Lead::query()
            ->visibleTo(Auth::user())
            ->with(['account:id,name', 'convertedAccount:id,name', 'convertedContact:id,first_name,last_name,email', 'tags:id,name', 'owner:id,name'])
            ->withCount(['activities', 'tasks', 'notes'])
            ->findOrFail($this->lead->id);

        $limit = $this->timelineLimit;
        $userId = Auth::id();

        $activities = Activity::query()
            ->where('subject_type', Lead::class)
            ->where('subject_id', $lead->id)
            ->with(['createdBy:id,name'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $tasks = Task::query()
            ->where('taskable_type', Lead::class)
            ->where('taskable_id', $lead->id)
            ->with(['assignedTo:id,name'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $notes = Note::query()
            ->where('noteable_type', Lead::class)
            ->where('noteable_id', $lead->id)
            ->with(['createdBy:id,name'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $timeline = collect()
            ->merge($activities->map(function (Activity $a) use ($userId) {
                return [
                    'kind' => 'activity',
                    'id' => $a->id,
                    'at' => $a->created_at,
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
                    'at' => $t->created_at,
                    'title' => $t->title,
                    'body' => $t->description,
                    'status' => $t->status,
                    'priority' => $t->priority,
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

        return view('livewire.crm.leads.show', [
            'lead' => $lead,
            'timeline' => $timeline,
            'activityTypes' => self::ACTIVITY_TYPES,
            'taskPriorities' => self::TASK_PRIORITIES,
            'statusLabel' => Lead::STATUSES[$lead->status] ?? $lead->status,
        ])->layoutData([
            'header' => $lead->display_name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Leads', 'url' => route('crm.leads.index')],
                ['label' => $lead->display_name],
            ],
        ]);
    }
}

