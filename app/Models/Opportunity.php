<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunity extends Model
{
    use HasFactory;
    use SoftDeletes;

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->can('crm.manage_all')) {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($user) {
            $sub
                ->where('owner_id', $user->id)
                ->orWhere(function (Builder $q) use ($user) {
                    $q->whereNull('owner_id')->where('created_by', $user->id);
                });
        });
    }

    public const STAGES = [
        'prospecting' => 'Prospecção',
        'qualification' => 'Qualificação',
        'proposal' => 'Proposta',
        'negotiation' => 'Negociação',
        'closed_won' => 'Ganha',
        'closed_lost' => 'Perdida',
    ];

    public const STAGE_DEFAULT_PROBABILITY = [
        'prospecting' => 10,
        'qualification' => 30,
        'proposal' => 55,
        'negotiation' => 75,
        'closed_won' => 100,
        'closed_lost' => 0,
    ];

    protected $fillable = [
        'name',
        'account_id',
        'primary_contact_id',
        'amount',
        'probability',
        'close_date',
        'stage',
        'owner_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'probability' => 'integer',
        'close_date' => 'date',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function primaryContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'primary_contact_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'taskable');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withTimestamps();
    }

    public function customFieldValues(): MorphMany
    {
        return $this->morphMany(CustomFieldValue::class, 'entity', 'entity_type', 'entity_id');
    }

    public function normalizeStageAttributes(): void
    {
        $stage = (string) ($this->stage ?? '');
        if ($stage === '' || ! array_key_exists($stage, self::STAGES)) {
            $stage = 'prospecting';
            $this->stage = $stage;
        }

        if ($this->probability === null) {
            $this->probability = self::STAGE_DEFAULT_PROBABILITY[$stage] ?? null;
        }

        if ($stage === 'closed_won') {
            $this->probability = 100;
            $this->close_date = $this->close_date ?? now()->toDateString();
        }

        if ($stage === 'closed_lost') {
            $this->probability = 0;
            $this->close_date = $this->close_date ?? now()->toDateString();
        }
    }
}
