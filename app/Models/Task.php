<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const MENU = 'menu';
    public const HAVE_TO_DO = 'have_to_do';
    public const BLANK_SHEET = 'blank_sheet';

    /** Task types and the names shown to the user. */
    public const TYPES = [
        self::MENU => 'Menu',
        self::HAVE_TO_DO => 'Have to do',
        self::BLANK_SHEET => 'Blank sheet',
    ];

    public const PRIORITIES = ['low', 'medium', 'high'];

    protected $fillable = [
        'type',
        'title',
        'description',
        'verb',
        'due_date',
        'is_done',
        'priority',
    ];

    protected $attributes = [
        'type' => self::HAVE_TO_DO,
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_done' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TaskItem::class)->orderBy('position')->orderBy('id');
    }

    public function typeName(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isMenu(): bool
    {
        return $this->type === self::MENU;
    }

    public function isHaveToDo(): bool
    {
        return $this->type === self::HAVE_TO_DO;
    }

    public function isBlankSheet(): bool
    {
        return $this->type === self::BLANK_SHEET;
    }
}
