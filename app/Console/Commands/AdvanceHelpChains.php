<?php

namespace App\Console\Commands;

use App\Models\HelpChain;
use App\Services\HelpChainRunner;
use Illuminate\Console\Command;

/**
 * Moves help chains forward: if nobody answered in time, ask the next way / next person.
 * The scheduler runs this every minute (see routes/console.php).
 */
class AdvanceHelpChains extends Command
{
    protected $signature = 'help:advance';

    protected $description = 'Ask the next person/way in help chains where nobody answered in time';

    public function handle(HelpChainRunner $runner): int
    {
        $count = 0;

        HelpChain::query()
            ->where('status', HelpChain::RUNNING)
            ->where('next_at', '<=', now())
            ->chunkById(100, function ($chains) use ($runner, &$count) {
                foreach ($chains as $chain) {
                    $runner->advance($chain);
                    $count++;
                }
            });

        $this->info("Help chains checked: {$count}");

        return self::SUCCESS;
    }
}
