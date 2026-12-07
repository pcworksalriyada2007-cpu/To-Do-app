@include('auth._errors')

<label for="name">Name</label>
<input type="text" id="name" name="name" value="{{ old('name', $contact->name) }}" required maxlength="100">

<label for="email">Email</label>
<input type="email" id="email" name="email" value="{{ old('email', $contact->email) }}" maxlength="255">

<label for="phone">Phone (WhatsApp / SMS)</label>
<input type="text" id="phone" name="phone" value="{{ old('phone', $contact->phoneForHumans()) }}" maxlength="30"
       placeholder="+968 9123 4567">
<div class="hint">With country code. An 8-digit number is taken as Oman (+968).</div>
