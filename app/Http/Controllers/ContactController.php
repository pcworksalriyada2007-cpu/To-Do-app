<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** People who can remind the user. */
class ContactController extends Controller
{
    public function index(Request $request)
    {
        $contacts = $request->user()->contacts()->withCount('shares')->get();

        return view('contacts.index', ['contacts' => $contacts, 'contact' => new Contact]);
    }

    public function store(Request $request)
    {
        $request->user()->contacts()->create($this->validated($request));

        return redirect()->route('contacts.index')->with('status', 'Contact added.');
    }

    public function edit(Request $request, Contact $contact)
    {
        $this->ensureContactOwner($request, $contact);

        return view('contacts.edit', compact('contact'));
    }

    public function update(Request $request, Contact $contact)
    {
        $this->ensureContactOwner($request, $contact);
        $contact->update($this->validated($request));

        return redirect()->route('contacts.index')->with('status', 'Contact saved.');
    }

    public function destroy(Request $request, Contact $contact)
    {
        $this->ensureContactOwner($request, $contact);
        $contact->delete(); // their share links stop working too

        return redirect()->route('contacts.index')->with('status', 'Contact deleted.');
    }

    private function ensureContactOwner(Request $request, Contact $contact): void
    {
        abort_unless($contact->user_id === $request->user()->id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $data['phone'] = Contact::normalizePhone($data['phone'] ?? null);

        if ($data['phone'] !== null && (strlen($data['phone']) < 10 || strlen($data['phone']) > 15)) {
            throw ValidationException::withMessages(['phone' => 'Write the phone number with its country code, e.g. +968 9123 4567.']);
        }
        if (empty($data['email']) && $data['phone'] === null) {
            throw ValidationException::withMessages(['email' => 'Give an email, a phone number, or both.']);
        }

        return $data;
    }
}
