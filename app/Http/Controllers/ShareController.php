<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Share;
use App\Models\Task;
use App\Notifications\ShareRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Send a task to a contact, so that the contact reminds the user. */
class ShareController extends Controller
{
    public function store(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);

        $data = $request->validate([
            'contact_id' => ['required', 'integer'],
            'channel' => ['required', Rule::in(array_keys(Share::CHANNELS))],
        ]);

        /** @var Contact|null $contact */
        $contact = $request->user()->contacts()->find($data['contact_id']);
        if (! $contact) {
            throw ValidationException::withMessages(['contact_id' => 'Choose one of your contacts.']);
        }
        if (! in_array($data['channel'], $contact->channels(), true)) {
            throw ValidationException::withMessages([
                'channel' => $contact->name.' has no '.($data['channel'] === Share::EMAIL ? 'email' : 'phone number').'.',
            ]);
        }

        $share = $task->shares()->create([
            'contact_id' => $contact->id,
            'channel' => $data['channel'],
            'token' => Share::newToken(),
            'sent_at' => now(),
        ]);

        if ($share->channel === Share::EMAIL) {
            Notification::route('mail', [$contact->email => $contact->name])->notify(new ShareRequest($share));

            return redirect()->route('tasks.show', $task)->with('status', "Email sent to {$contact->name}.");
        }

        // WhatsApp / SMS: open the app with the message ready; the user presses Send.
        return redirect()->away($share->appLink());
    }

    /** Stop sharing: the contact's link stops working. */
    public function destroy(Request $request, Task $task, Share $share)
    {
        $this->ensureOwner($request, $task);
        $share->delete();

        return redirect()->route('tasks.show', $task)->with('status', 'Sharing stopped. That link no longer works.');
    }

    /** The page the contact opens (no login). */
    public function show(string $token)
    {
        $share = Share::where('token', $token)->with(['task.user', 'task.items', 'contact'])->first();
        abort_if(! $share || ! $share->task, 404); // unknown link, or task in the trash

        if (! $share->viewed_at) {
            $share->forceFill(['viewed_at' => now()])->save();
        }

        return view('shared.show', ['share' => $share, 'task' => $share->task]);
    }
}
