<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Task extends Model
{
    use SoftDeletes;

    // ----- Types -----
    public const TODO = 'todo';               // something to do: items and "remind me when…" are optional
    public const BLANK_SHEET = 'blank_sheet'; // a note to read later

    /** Task types and the names shown to the user. */
    public const TYPES = [
        self::TODO => 'To do list',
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
        self::TODO => self::DONE_ON_CLICK,
        self::BLANK_SHEET => self::DONE_ON_SEE,
    ];

    // ----- Delete rules -----
    public const DELETE_NEVER = 'never';
    public const DELETE_AFTER_DONE = 'after_done';
    public const DELETE_TIMER = 'timer';
    public const DELETE_AFTER_REMINDERS = 'after_reminders';
    public const DELETE_ONCE_READ = 'once_read';
    public const DELETE_AFTER_READINGS = 'after_readings';

    /** Delete rules and the names shown to the user. */
    public const DELETE_RULES = [
        self::DELETE_AFTER_DONE => 'After done',
        self::DELETE_TIMER => 'Timer',
        self::DELETE_AFTER_REMINDERS => 'After N reminders',
        self::DELETE_ONCE_READ => 'Once read',
        self::DELETE_AFTER_READINGS => 'After N readings',
        self::DELETE_NEVER => 'Never (keep it)',
    ];

    /** Which delete rules each type can use ("never" is always allowed). */
    public const DELETE_RULES_BY_TYPE = [
        self::TODO => [self::DELETE_AFTER_DONE, self::DELETE_AFTER_REMINDERS, self::DELETE_TIMER, self::DELETE_NEVER],
        self::BLANK_SHEET => [self::DELETE_ONCE_READ, self::DELETE_AFTER_READINGS, self::DELETE_NEVER],
    ];

    /** Default delete rule for each type: [rule, count]. */
    public const DEFAULT_DELETE = [
        self::TODO => [self::DELETE_AFTER_DONE, null],
        self::BLANK_SHEET => [self::DELETE_ONCE_READ, null],
    ];

    /** Days a task stays in the trash before it is removed for good. */
    public const TRASH_DAYS = 7;

    public const PRIORITIES = ['low', 'medium', 'high'];

    protected $fillable = [
        'type',
        'title',
        'description',
        'verb',
        'due_date',
        'is_done',
        'done_mode',
        'delete_rule',
        'delete_count',
        'delete_at',
        'priority',
    ];

    protected $attributes = [
        'type' => self::TODO,
        'done_mode' => self::DONE_ON_CLICK,
        'delete_rule' => self::DELETE_NEVER,
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_done' => 'boolean',
            'done_at' => 'datetime',
            'delete_at' => 'datetime',
            'delete_count' => 'integer',
            'read_count' => 'integer',
            'reminded_count' => 'integer',
            'auto_deleted' => 'boolean',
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

    public function trigger(): BelongsTo
    {
        return $this->belongsTo(Trigger::class);
    }

    /** Link the task to the trigger of its verb (TO DO LIST only). */
    public function syncTrigger(): void
    {
        $trigger = $this->isTodo() ? Trigger::forVerb($this->user, $this->verb) : null;
        if ($this->trigger_id !== $trigger?->id) {
            $this->trigger_id = $trigger?->id;
            $this->saveQuietly();
        }
    }

    public function verbIsThisApp(): bool
    {
        return $this->isTodo() && Trigger::isThisApp($this->verb);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(Share::class)->latest('sent_at');
    }

    public function helpChains(): HasMany
    {
        return $this->hasMany(HelpChain::class)->latest('id');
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

    public function isTodo(): bool
    {
        return $this->type === self::TODO;
    }

    /**
     * Keep a list's "done" in step with its items, after an item changed:
     *  - the last open item is ticked (or the last open one removed) -> the list is done;
     *  - an item is unticked -> the list is not done any more.
     * Anything else changes nothing, so a list marked done by hand with items left stays done.
     */
    public function syncDoneWithItems(bool $itemOpened): void
    {
        if ($itemOpened) {
            if ($this->is_done) {
                $this->update(['is_done' => false]);
            }

            return;
        }

        $hasItems = $this->items()->exists();
        $allDone = $this->items()->where('is_done', false)->doesntExist();
        if ($hasItems && $allDone && ! $this->is_done) {
            $this->update(['is_done' => true]);
        }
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

    /** Delete rule in words, e.g. "After 5 reminders". */
    public function deleteRuleText(): string
    {
        return match ($this->delete_rule) {
            self::DELETE_AFTER_DONE => 'After done',
            self::DELETE_TIMER => $this->delete_at ? 'On '.$this->delete_at->format('D M j, H:i') : 'Timer',
            self::DELETE_AFTER_REMINDERS => 'After '.$this->delete_count.' '.str('reminder')->plural($this->delete_count),
            self::DELETE_ONCE_READ => 'Once read',
            self::DELETE_AFTER_READINGS => 'After '.$this->delete_count.' '.str('reading')->plural($this->delete_count),
            default => 'Never',
        };
    }

    /** Has this task reached its delete rule? */
    public function shouldAutoDelete(?Carbon $now = null): bool
    {
        $now ??= now();

        return match ($this->delete_rule) {
            self::DELETE_AFTER_DONE => $this->is_done,
            self::DELETE_TIMER => $this->delete_at !== null && $this->delete_at->lte($now),
            self::DELETE_AFTER_REMINDERS => $this->delete_count > 0 && $this->reminded_count >= $this->delete_count,
            self::DELETE_ONCE_READ => $this->read_count >= 1,
            self::DELETE_AFTER_READINGS => $this->delete_count > 0 && $this->read_count >= $this->delete_count,
            default => false,
        };
    }

    /** Move to the trash because the delete rule was reached. */
    public function autoDelete(): void
    {
        $this->auto_deleted = true;
        $this->save();
        $this->delete();
    }

    /** Bring back from the trash. */
    public function restoreFromTrash(): void
    {
        // If its own rule moved it to the trash, it would go straight back: turn auto-delete off.
        if ($this->auto_deleted) {
            $this->delete_rule = self::DELETE_NEVER;
            $this->auto_deleted = false;
        }
        $this->restore();

        // Reminders that were due while in the trash jump to their next time (no late flood).
        foreach ($this->reminders as $reminder) {
            if ($reminder->next_at && $reminder->next_at->lte(now())) {
                $reminder->next_at = $reminder->nextTimeAfter(now());
                $reminder->save();
            }
        }
    }

    /** When it will be removed from the trash for good. */
    public function purgeAt(): ?Carbon
    {
        return $this->deleted_at?->copy()->addDays(self::TRASH_DAYS);
    }
}
