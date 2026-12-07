<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Reminder extends Model
{
    public const ONCE = 'once';
    public const EVERY = 'every';
    public const IN_AND_IN = 'in_and_in';

    public const KINDS = [
        self::ONCE => 'Once',
        self::EVERY => 'Every…',
        self::IN_AND_IN => 'In… and in…',
    ];

    public const UNITS = ['minute', 'hour', 'day', 'week', 'month'];

    protected $fillable = [
        'kind', 'remind_at', 'every_value', 'every_unit', 'times', 'offsets', 'next_at',
    ];

    protected function casts(): array
    {
        return [
            'remind_at' => 'datetime',
            'next_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'times' => 'array',
            'offsets' => 'array',
            'every_value' => 'integer',
            'sent_count' => 'integer',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Add "value unit" to a time, e.g. (time, 2, 'hour'). */
    public static function addUnits(CarbonInterface $time, int $value, string $unit): Carbon
    {
        $time = Carbon::instance($time);

        return match ($unit) {
            'minute' => $time->addMinutes($value),
            'hour' => $time->addHours($value),
            'day' => $time->addDays($value),
            'week' => $time->addWeeks($value),
            'month' => $time->addMonthsNoOverflow($value),
        };
    }

    /** The first time this reminder should be sent. */
    public function firstTime(): ?Carbon
    {
        return match ($this->kind) {
            self::ONCE, self::EVERY => $this->remind_at?->copy(),
            self::IN_AND_IN => isset($this->times[0]) ? Carbon::parse($this->times[0]) : null,
        };
    }

    /** The next send time after $after, or null when there are no more. */
    public function nextTimeAfter(CarbonInterface $after): ?Carbon
    {
        switch ($this->kind) {
            case self::ONCE:
                return $this->remind_at->gt($after) ? $this->remind_at->copy() : null;

            case self::EVERY:
                $next = $this->remind_at->copy();
                // Skip missed times instead of sending many at once.
                for ($i = 0; $next->lte($after) && $i < 100000; $i++) {
                    $next = self::addUnits($next, $this->every_value, $this->every_unit);
                }

                return $next;

            case self::IN_AND_IN:
                foreach ($this->times as $time) {
                    $time = Carbon::parse($time);
                    if ($time->gt($after)) {
                        return $time;
                    }
                }

                return null;
        }

        return null;
    }

    /** Record that the reminder was sent now, and move next_at forward. */
    public function markSent(?CarbonInterface $now = null): void
    {
        $now ??= now();

        $this->sent_count++;
        $this->last_sent_at = $now;
        $this->next_at = $this->nextTimeAfter($now);
        $this->save();
    }

    public function isFinished(): bool
    {
        return $this->next_at === null;
    }

    /** Short text for the user, e.g. "Every 2 days, from Dec 8, 9:00". */
    public function describe(): string
    {
        $fmt = 'M j, H:i';

        return match ($this->kind) {
            self::ONCE => 'Once, at '.$this->remind_at->format($fmt),
            self::EVERY => 'Every '.$this->every_value.' '.str($this->every_unit)->plural($this->every_value)
                .', from '.$this->remind_at->format($fmt),
            self::IN_AND_IN => ucfirst(collect($this->offsets)
                ->map(fn ($o) => 'in '.$o['value'].' '.str($o['unit'])->plural($o['value']))
                ->join(', ', ' and '))
                .' (set '.$this->created_at?->format($fmt).')',
            default => $this->kind,
        };
    }
}
