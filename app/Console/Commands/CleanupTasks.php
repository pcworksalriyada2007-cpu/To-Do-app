<?php

namespace App\Console\Commands;

use App\Models\Task;
use Illuminate\Console\Command;

/**
 * 1. Moves tasks whose delete rule is reached to the trash.
 * 2. Removes tasks that have been in the trash for 7 days, for good.
 * The scheduler runs this every minute (see routes/console.php).
 */
class CleanupTasks extends Command
{
    protected $signature = 'tasks:cleanup';

    protected $description = 'Apply delete rules and empty old tasks from the trash';

    public function handle(): int
    {
        $now = now();
        $trashed = 0;

        Task::query()
            ->where('delete_rule', '!=', Task::DELETE_NEVER)
            ->chunkById(200, function ($tasks) use ($now, &$trashed) {
                foreach ($tasks as $task) {
                    if ($task->shouldAutoDelete($now)) {
                        $task->autoDelete();
                        $trashed++;
                    }
                }
            });

        $purged = 0;
        Task::onlyTrashed()
            ->where('deleted_at', '<=', $now->copy()->subDays(Task::TRASH_DAYS))
            ->chunkById(200, function ($tasks) use (&$purged) {
                foreach ($tasks as $task) {
                    $task->forceDelete(); // items and reminders go with it (cascade)
                    $purged++;
                }
            });

        $this->info("Moved to trash: {$trashed}, removed for good: {$purged}");

        return self::SUCCESS;
    }
}
