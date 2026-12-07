<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\HelpChain;
use App\Models\HelpChainStep;
use App\Models\Share;
use App\Models\Task;
use App\Notifications\HelpChainUpdate;
use App\Notifications\ShareRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Starts help chains and moves them forward. */
class HelpChainRunner
{
    public function __construct(private TwilioSender $twilio)
    {
    }

    /**
     * @param  Collection<int, Contact>  $people  in order: first asked first
     * @param  array<int, string>  $ways  in order, e.g. ['whatsapp', 'email', 'sms']
     */
    public function start(Task $task, Collection $people, array $ways, int $waitMinutes): HelpChain
    {
        $chain = $task->helpChains()->create([
            'wait_minutes' => $waitMinutes,
            'status' => HelpChain::RUNNING,
            'next_at' => now(),
        ]);

        // Person 1 by every way in order, then person 2 …  (ways the person has no address for are left out)
        $position = 0;
        foreach ($people as $contact) {
            foreach ($ways as $way) {
                if (in_array($way, $contact->channels(), true)) {
                    $chain->steps()->create(['position' => $position++, 'contact_id' => $contact->id, 'channel' => $way]);
                }
            }
        }

        $this->advance($chain); // the first message goes now

        return $chain->fresh();
    }

    /** Called every minute for running chains whose time has come (and once at the start). */
    public function advance(HelpChain $chain): void
    {
        if (! $chain->isRunning()) {
            return;
        }

        $task = $chain->task; // null when the task is in the trash
        if (! $task || $task->is_done) {
            $this->finish($chain, HelpChain::DONE);

            return;
        }

        // Send the next step. Ways that can't be sent (not set up, error) are skipped at once.
        while ($step = $chain->steps()->where('status', HelpChainStep::PENDING)->first()) {
            if ($this->send($step, $task)) {
                $chain->update(['next_at' => now()->addMinutes($chain->wait_minutes)]);

                return;
            }
        }

        // Nothing left to send, and the last person had their time: nobody answered.
        $this->finish($chain, HelpChain::NO_ANSWER);
        $task->user->notify(new HelpChainUpdate($task,
            'Nobody answered your request for help with "'.$task->title.'".'));
    }

    /** A contact pressed "OK, I'll remind them". */
    public function answered(Share $share): void
    {
        $share->forceFill(['answered_at' => now()])->save();

        $step = HelpChainStep::where('share_id', $share->id)->first();
        $chain = $step?->chain;
        if ($chain && $chain->isRunning()) {
            $this->finish($chain, HelpChain::ANSWERED);
        }

        $share->task->user->notify(new HelpChainUpdate($share->task,
            $share->contact->name.' will remind you about "'.$share->task->title.'".'));
    }

    public function stop(HelpChain $chain): void
    {
        if ($chain->isRunning()) {
            $this->finish($chain, HelpChain::STOPPED);
        }
    }

    private function finish(HelpChain $chain, string $status): void
    {
        $chain->update(['status' => $status, 'next_at' => null, 'finished_at' => now()]);
        $chain->steps()->where('status', HelpChainStep::PENDING)->update(['status' => HelpChainStep::SKIPPED, 'note' => 'not needed']);
    }

    /** Returns true when the message went out. */
    private function send(HelpChainStep $step, Task $task): bool
    {
        $contact = $step->contact;

        if (in_array($step->channel, [Share::WHATSAPP, Share::SMS], true) && ! $this->twilio->isConfigured($step->channel)) {
            $step->update(['status' => HelpChainStep::SKIPPED, 'note' => 'not set up yet', 'done_at' => now()]);

            return false;
        }

        $share = $task->shares()->create([
            'contact_id' => $contact->id,
            'channel' => $step->channel,
            'token' => Share::newToken(),
            'sent_at' => now(),
        ]);

        try {
            if ($step->channel === Share::EMAIL) {
                Notification::route('mail', [$contact->email => $contact->name])->notify(new ShareRequest($share));
                $note = null;
            } else {
                $note = 'id '.$this->twilio->send($step->channel, $contact->phone, $share->messageText());
            }
        } catch (Throwable $e) {
            $share->delete();
            $step->update(['status' => HelpChainStep::SKIPPED, 'note' => mb_substr($e->getMessage(), 0, 250), 'done_at' => now()]);

            return false;
        }

        $step->update(['status' => HelpChainStep::SENT, 'share_id' => $share->id, 'note' => $note, 'done_at' => now()]);

        return true;
    }
}
