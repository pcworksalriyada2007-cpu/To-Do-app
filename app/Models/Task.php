<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    // ----- Types -----
    public const MENU = 'menu';
    public const HAVE_TO_DO = 'have_to_do';
    public const BLANK_SHEET = 'blank_sheet';

    /** Task types and the names shown to the user. */
    public const TYPES = [
        self::MENU => 'Menu',
        self::HAVE_TO_DO => 'Have to do',
        self::BLANK_SHEET => 'Blank sheet',
    ];

    // ----- Mark done ways -----
    public const DONE_AFTER_REMIND = 'after_remind';
    public const DONE_ON_CLICK = 'on_click';
    public const DONE_ON_SEE = 'on_see';

    /** Mark-done ways and the names shown to the user. */
    public const DONE_MODES = [
        self::DONE_AFTER_REMIND => 'After remind',
        self::DONE_ON_CLICK => 'When I click',
        self::DONE_ON_SEE => 'When I see it',
    ];

    /** Default mark-done way for each type. */
    public const DEFAULT_DONE_MODE = [
        self::MENU => self::DONE_ON_CLICK,
        self::HAVE_TO_DO => self::DONE_ON_CLICK,
        self::BLANK_SHEET => self::DONE_ON_SEE,
    ];

    public const PRIORITIES = ['low', 'medium', 'high'];

    protected $fillable = [
        'type',
        'title',
        'description',
        'verb',
        'due_date',
        'is_done',
        'done_mode',
        'priority',
    ];

    protected $attributes = [
        'type' => self::HAVE_TO_DO,
        'done_mode' => self::DONE_ON_CLICK,
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_done' => 'boolean',
            'done_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keep done_at in step with is_done.
        static::saving(function (Task $task) {
            if ($task->isDirty('is_done')) {
                $task->done_at = $task->is_done ? now() : null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TaskItem::class)->orderBy('position')->orderBy('id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class)->orderByRaw('next_at IS NULL, next_at');
    }

    public function typeName(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function doneModeName(): string
    {
        return self::DONE_MODES[$this->done_mode] ?? $this->done_mode;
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

    /** Called when the user opens the task page. */
    public function markSeen(): void
    {
        if ($this->done_mode === self::DONE_ON_SEE && ! $this->is_done) {
            $this->update(['is_done' => true]);
        }
    }

    /** Called after a reminder for this task is sent (reminders come in a later step). */
    public function markReminded(): void
    {
        if ($this->done_mode === self::DONE_AFTER_REMIND && ! $this->is_done) {
            $this->update(['is_done' => true]);
        }
    }
}
