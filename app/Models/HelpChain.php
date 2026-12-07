<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Asks people one by one to remind the user, until someone answers. */
class HelpChain extends Model
{
    public const RUNNING = 'running';
    public const ANSWERED = 'answered';   // a contact pressed "OK, I'll remind them"
    public const DONE = 'done';           // the task was done (or deleted)
    public const NO_ANSWER = 'no_answer'; // everyone was asked, nobody answered
    public const STOPPED = 'stopped';     // the user stopped it

    public const STATUS_TEXT = [
        self::RUNNING => 'Running',
        self::ANSWERED => 'Answered',
        self::DONE => 'Stopped: task done',
        self::NO_ANSWER => 'Nobody answered',
        self::STOPPED => 'Stopped by you',
    ];

    protected $fillable = ['wait_minutes', 'status', 'next_at', 'finished_at'];

    protected function casts(): array
    {
        return ['next_at' => 'datetime', 'finished_at' => 'datetime', 'wait_minutes' => 'integer'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(HelpChainStep::class)->orderBy('position');
    }

    public function isRunning(): bool
    {
        return $this->status === self::RUNNING;
    }

    public function statusText(): string
    {
        return self::STATUS_TEXT[$this->status] ?? $this->status;
    }

    /** The share that was answered, if any. */
    public function answeredShare(): ?Share
    {
        return Share::whereIn('id', $this->steps()->whereNotNull('share_id')->pluck('share_id'))
            ->whereNotNull('answered_at')
            ->with('contact')
            ->first();
    }
}
