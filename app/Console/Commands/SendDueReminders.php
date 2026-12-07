<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Notifications\TaskReminder;
use Illuminate\Console\Command;

/**
 * Finds reminders whose time has come and sends them.
 * The scheduler runs this every minute (see routes/console.php).
 */
class SendDueReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Send all reminders that are due now';

    public function handle(): int
    {
        $now = now();
        $sent = 0;
        $skipped = 0;

        Reminder::query()
            ->whereNotNull('next_at')
            ->where('next_at', '<=', $now)
            ->whereHas('task') // not for tasks in the trash
            ->with('task.user')
            ->orderBy('next_at')
            ->chunkById(100, function ($reminders) use ($now, &$sent, &$skipped) {
                foreach ($reminders as $reminder) {
                    $task = $reminder->task;

                    // Task already done (or has no owner): don't send, just move to the next time.
                    if ($task->is_done || ! $task->user) {
                        $reminder->next_at = $reminder->nextTimeAfter($now);
                        $reminder->save();
                        $skipped++;

                        continue;
                    }

                    // Move next_at forward first, so a crash can never send the same reminder twice.
                    $reminder->markSent($now);

                    $task->increment('reminded_count'); // used by "delete after N reminders"
                    $task->user->notify(new TaskReminder($task));
                    $task->markReminded(); // "After remind" tasks become done now

                    $sent++;
                }
            });

        $this->info("Reminders sent: {$sent}, skipped (task done): {$skipped}");

        return self::SUCCESS;
    }
}
