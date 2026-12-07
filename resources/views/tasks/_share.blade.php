@php($contacts = auth()->user()->contacts)

<div class="card" style="margin-bottom:16px">
    <strong>Ask someone to remind you</strong>

    @if ($task->shares->isNotEmpty())
        <ul class="items">
            @foreach ($task->shares as $share)
                <li>
                    <span>
                        {{ $share->contact->name }} &middot; {{ $share->channelName() }}
                        <br>
                        <small class="meta">
                            sent {{ $share->sent_at->diffForHumans() }}
                            &middot; {{ $share->answered_at ? 'answered '.$share->answered_at->diffForHumans() : ($share->viewed_at ? 'opened '.$share->viewed_at->diffForHumans() : 'not opened yet') }}
                        </small>
                    </span>
                    @if ($share->appLink())
                        <a href="{{ $share->appLink() }}" class="btn btn-light btn-sm" title="Open the message again">Resend</a>
                    @endif
                    <form method="POST" action="{{ route('tasks.shares.destroy', [$task, $share]) }}"
                          onsubmit="return confirm('Stop sharing? Their link will stop working.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-light btn-sm" title="Stop sharing">&times;</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($contacts->isEmpty())
        <p class="meta">First <a href="{{ route('contacts.index') }}">add a contact</a> (name + phone and/or email).</p>
    @else
        @if ($errors->hasAny(['contact_id', 'channel']))
            <div class="errors" style="margin-top:10px">{{ $errors->first('contact_id') ?: $errors->first('channel') }}</div>
        @endif
        <form method="POST" action="{{ route('tasks.shares.store', $task) }}" id="share-form" class="inline" style="margin-top:10px; flex-wrap:wrap">
            @csrf
            <select name="contact_id" id="share-contact" style="flex:1; min-width:140px">
                @foreach ($contacts as $c)
                    <option value="{{ $c->id }}" data-channels="{{ implode(' ', $c->channels()) }}"
                            @selected(old('contact_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            @foreach (\App\Models\Share::CHANNELS as $key => $name)
                <button type="submit" name="channel" value="{{ $key }}" class="btn btn-sm" data-channel="{{ $key }}">{{ $name }}</button>
            @endforeach
        </form>
        <div class="hint">
            Email is sent by the app. WhatsApp and SMS open with the message ready: you press Send.
            The message has a link where they can see if the task is done.
        </div>
        <script>
            (function () {
                const select = document.getElementById('share-contact');
                function update() {
                    const ok = select.selectedOptions[0].dataset.channels.split(' ');
                    document.querySelectorAll('#share-form [data-channel]').forEach(b => {
                        b.hidden = !ok.includes(b.dataset.channel);
                    });
                }
                select.addEventListener('change', update);
                update();
            })();
        </script>
    @endif
</div>
