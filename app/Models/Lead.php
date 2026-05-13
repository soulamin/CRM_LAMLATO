<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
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

    public const STATUSES = [
        'new' => 'Novo',
        'contacted' => 'Contatado',
        'qualified' => 'Qualificado',
        'unqualified' => 'Não qualificado',
        'converted' => 'Convertido',
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'company',
        'account_id',
        'email',
        'phone',
        'source',
        'status',
        'score',
        'converted_account_id',
        'converted_contact_id',
        'converted_at',
        'owner_id',
        'created_by',
        'updated_by',
    ];

    protected $appends = ['display_name'];

    protected $casts = [
        'score' => 'integer',
        'converted_at' => 'datetime',
    ];

    public function getDisplayNameAttribute(): string
    {
        $name = trim(implode(' ', array_filter([$this->first_name, $this->last_name])));

        if ($name !== '') {
            return $name;
        }

        if (($this->company ?? '') !== '') {
            return (string) $this->company;
        }

        return (string) ($this->email ?? '');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function convertedAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'converted_account_id');
    }

    public function convertedContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'converted_contact_id');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withTimestamps();
    }

    public function customFieldValues(): MorphMany
    {
        return $this->morphMany(CustomFieldValue::class, 'entity', 'entity_type', 'entity_id');
    }

    public function calculateScore(): int
    {
        $score = 0;

        if (($this->email ?? '') !== '') {
            $score += 15;
        }
        if (($this->phone ?? '') !== '') {
            $score += 15;
        }
        if (($this->company ?? '') !== '') {
            $score += 10;
        }
        if (($this->source ?? '') !== '') {
            $score += 5;
        }

        $score += match ($this->status) {
            'new' => 0,
            'qualified' => 25,
            'contacted' => 10,
            'converted' => 35,
            'unqualified' => -10,
            default => 0,
        };

        return max(0, min(100, $score));
    }

    public function isConverted(): bool
    {
        return $this->status === 'converted' || $this->converted_at !== null;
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
}
