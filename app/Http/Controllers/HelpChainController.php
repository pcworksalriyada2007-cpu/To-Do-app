<?php

namespace App\Http\Controllers;

use App\Models\HelpChain;
use App\Models\Share;
use App\Models\Task;
use App\Services\HelpChainRunner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Automatic help: ask people one by one until someone answers. */
class HelpChainController extends Controller
{
    public function store(Request $request, Task $task, HelpChainRunner $runner)
    {
        $this->ensureOwner($request, $task);

        if ($task->helpChains()->where('status', HelpChain::RUNNING)->exists()) {
            throw ValidationException::withMessages(['people' => 'Help is already running for this task.']);
        }

        $ways = array_keys(Share::CHANNELS);
        $data = $request->validate([
            'people' => ['required', 'array', 'min:1', 'max:3'],
            'people.*' => ['nullable', 'integer'],
            'ways' => ['required', 'array', 'min:1', 'max:3'],
            'ways.*' => ['nullable', Rule::in($ways)],
            'wait_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        // Keep the order, drop empty choices and repeats.
        $peopleIds = collect($data['people'])->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $wayOrder = collect($data['ways'])->filter()->unique()->values()->all();

        $contacts = $request->user()->contacts()->whereIn('id', $peopleIds)->get()->keyBy('id');
        $people = $peopleIds->map(fn ($id) => $contacts->get($id))->filter()->values();

        if ($people->isEmpty()) {
            throw ValidationException::withMessages(['people' => 'Choose at least one of your contacts.']);
        }
        if ($wayOrder === []) {
            throw ValidationException::withMessages(['ways' => 'Choose at least one way.']);
        }
        if ($people->every(fn ($p) => array_intersect($wayOrder, $p->channels()) === [])) {
            throw ValidationException::withMessages(['ways' => 'None of these people can be reached by the ways you chose.']);
        }

        $chain = $runner->start($task, $people, $wayOrder, (int) $data['wait_minutes']);

        $first = $chain->steps()->where('status', 'sent')->with('contact')->first();
        $message = $first
            ? "Help started: asked {$first->contact->name} by {$first->channelName()}."
            : 'Help could not start: none of the chosen ways is set up yet (only Email works without Twilio).';

        return redirect()->route('tasks.show', $task)->with('status', $message);
    }

    public function stop(Request $request, Task $task, HelpChain $helpChain, HelpChainRunner $runner)
    {
        $this->ensureOwner($request, $task);
        $runner->stop($helpChain);

        return redirect()->route('tasks.show', $task)->with('status', 'Help stopped.');
    }

    /** The contact pressed "OK, I'll remind them" (no login). */
    public function answer(string $token, HelpChainRunner $runner)
    {
        $share = Share::where('token', $token)->with(['task.user', 'contact'])->first();
        abort_if(! $share || ! $share->task, 404);

        if (! $share->answered_at) {
            $runner->answered($share);
        }

        return redirect()->route('shared.show', $token)->with('status', 'Thank you! '.$share->task->user->name.' has been told.');
    }
}
