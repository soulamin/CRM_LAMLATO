<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomFieldDefinition extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPES = [
        'text',
        'number',
        'date',
        'boolean',
        'select',
    ];

    protected $fillable = [
        'entity_type',
        'key',
        'label',
        'type',
        'options',
        'required',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'options' => 'array',
        'required' => 'boolean',
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function values(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class, 'definition_id');
    }
}
