<?php

namespace App\Http\Controllers;

use App\Models\Trigger;
use Illuminate\Http\Request;

/** The user's verbs ("I open Claude") and their links for phone automations. */
class TriggerController extends Controller
{
    public function index(Request $request)
    {
        $triggers = $request->user()->triggers()
            ->withCount(['tasks', 'tasks as open_tasks_count' => fn ($q) => $q->where('is_done', false)])
            ->orderBy('name')
            ->get();

        return view('triggers.index', compact('triggers'));
    }

    /** "Test now" button: fire it from the page (ignores the cooldown). */
    public function test(Request $request, Trigger $trigger)
    {
        $this->ensureTriggerOwner($request, $trigger);
        $sent = $trigger->fire(ignoreCooldown: true);

        return back()->with('status', "Test done: {$sent} ".str('reminder')->plural($sent).' sent.');
    }

    /** Make a new secret link (the old one stops working). */
    public function regenerate(Request $request, Trigger $trigger)
    {
        $this->ensureTriggerOwner($request, $trigger);
        $trigger->update(['token' => Trigger::newToken()]);

        return back()->with('status', 'New link made. Put the new link in your phone automation.');
    }

    public function destroy(Request $request, Trigger $trigger)
    {
        $this->ensureTriggerOwner($request, $trigger);
        abort_if($trigger->tasks()->withTrashed()->exists(), 422, 'This trigger is still used by tasks.');
        $trigger->delete();

        return back()->with('status', 'Trigger deleted.');
    }

    private function ensureTriggerOwner(Request $request, Trigger $trigger): void
    {
        abort_unless($trigger->user_id === $request->user()->id, 404);
    }
}
