<?php

namespace App\Models;

use App\Notifications\TaskReminder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** A "verb" like "I open Claude", with a secret link for a phone automation. */
class Trigger extends Model
{
    /** These verbs are handled inside the app: the task shows when you open To Do. */
    public const THIS_APP = ['i open this app', 'i open the app', 'i open to do', 'i open the to do app'];

    /** After firing, ignore the link for this many minutes (opening Claude 20 times = 1 reminder). */
    public const COOLDOWN_MINUTES = 10;

    protected $fillable = ['name', 'name_key', 'token'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return ['last_fired_at' => 'datetime', 'fire_count' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** "  I open Claude! " -> "i open claude" */
    public static function normalize(?string $verb): string
    {
        $verb = mb_strtolower(rtrim(trim((string) $verb), ' .!?…'));

        return trim(preg_replace('/\s+/', ' ', $verb));
    }

    public static function isThisApp(?string $verb): bool
    {
        return in_array(self::normalize($verb), self::THIS_APP, true);
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** The user's trigger for this verb (made if new), or null when no link is needed. */
    public static function forVerb(User $user, ?string $verb): ?self
    {
        $key = self::normalize($verb);
        if ($key === '' || self::isThisApp($verb)) {
            return null;
        }

        return $user->triggers()->firstOrCreate(
            ['name_key' => $key],
            ['name' => trim($verb), 'token' => self::newToken()],
        );
    }

    public function url(): string
    {
        return route('hook', $this->token);
    }

    public function inCooldown(?Carbon $now = null): bool
    {
        $now ??= now();

        return $this->last_fired_at !== null
            && $this->last_fired_at->gt($now->copy()->subMinutes(self::COOLDOWN_MINUTES));
    }

    /**
     * Send reminders for all open HAVE TO DO tasks of this trigger.
     * Returns how many were sent, or null when ignored because of the cooldown.
     */
    public function fire(bool $ignoreCooldown = false): ?int
    {
        $now = now();
        if (! $ignoreCooldown && $this->inCooldown($now)) {
            return null;
        }

        $this->last_fired_at = $now;
        $this->fire_count++;
        $this->save();

        $sent = 0;
        $tasks = $this->tasks()->where('type', Task::HAVE_TO_DO)->where('is_done', false)->with('user')->get();
        foreach ($tasks as $task) {
            $task->increment('reminded_count');
            $task->user->notify(new TaskReminder($task, 'Because: '.$this->name));
            $task->markReminded(); // "After remind" tasks become done now
            $sent++;
        }

        return $sent;
    }
}
