@php($contacts = auth()->user()->contacts)
@php($chain = $task->helpChains->first())
@php($twilio = app(\App\Services\TwilioSender::class))

<div class="card" style="margin-bottom:16px">
    <strong>Automatic help</strong>
    <div class="meta">Ask people one by one. If nobody presses "OK, I'll remind them" in time, the next way or person is asked.</div>

    @if ($chain)
        <div class="chain {{ $chain->isRunning() ? 'running' : '' }}">
            <div>
                <b>{{ $chain->statusText() }}</b>
                @if ($chain->status === 'answered' && ($answered = $chain->answeredShare()))
                    &mdash; {{ $answered->contact->name }} will remind you ({{ $answered->answered_at->diffForHumans() }}).
                @endif
                @if ($chain->isRunning() && $chain->next_at)
                    <span class="meta">&middot; next {{ $chain->next_at->diffForHumans() }}</span>
                @endif
            </div>
            <ol class="steps">
                @foreach ($chain->steps as $step)
                    <li class="step-{{ $step->status }}">
                        {{ $step->contact->name }} &middot; {{ $step->channelName() }}
                        <span class="meta">
                            @if ($step->status === 'sent')
                                &mdash; sent {{ $step->done_at->format('H:i') }}
                                @if ($step->share?->answered_at) &mdash; <b>answered</b> @elseif ($step->share?->viewed_at) &mdash; opened @endif
                            @elseif ($step->status === 'skipped')
                                &mdash; skipped ({{ $step->note }})
                            @else
                                &mdash; waiting
                            @endif
                        </span>
                    </li>
                @endforeach
            </ol>
            @if ($chain->isRunning())
                <form method="POST" action="{{ route('tasks.help.stop', [$task, $chain]) }}">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm">Stop</button>
                </form>
            @endif
        </div>
    @endif

    @if ((! $chain || ! $chain->isRunning()) && ! $task->is_done)
        @if ($contacts->isEmpty())
            <p class="meta">First <a href="{{ route('contacts.index') }}">add a contact</a>.</p>
        @else
            @if ($errors->hasAny(['people', 'ways', 'wait_minutes']))
                <div class="errors" style="margin-top:10px">
                    {{ $errors->first('people') ?: ($errors->first('ways') ?: $errors->first('wait_minutes')) }}
                </div>
            @endif
            <details {{ $errors->hasAny(['people', 'ways', 'wait_minutes']) ? 'open' : '' }} style="margin-top:10px">
                <summary class="btn btn-sm" style="display:inline-block">{{ $chain ? 'Start again' : 'Start automatic help' }}</summary>
                <form method="POST" action="{{ route('tasks.help.store', $task) }}">
                    @csrf
                    <label>People, in order</label>
                    <div class="hint" style="margin:0 0 8px">Person 1 is asked first. 2 and 3 are only asked if nobody answered before.</div>
                    @for ($i = 0; $i < 3; $i++)
                        <div class="inline" style="margin-bottom:6px">
                            <span style="min-width:24px">{{ $i + 1 }}.</span>
                            <select name="people[{{ $i }}]" data-no-repeat="people" aria-label="Person {{ $i + 1 }}">
                                @if ($i > 0)
                                    <option value="">— nobody —</option>
                                @endif
                                @foreach ($contacts as $c)
                                    <option value="{{ $c->id }}" @selected(old("people.$i", $i === 0 ? $contacts->first()->id : null) == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endfor

                    <label>Ways, in order</label>
                    @php($defaultWays = ['whatsapp', 'email', 'sms'])
                    @for ($i = 0; $i < 3; $i++)
                        <div class="inline" style="margin-bottom:6px">
                            <span style="min-width:24px">{{ $i + 1 }}.</span>
                            <select name="ways[{{ $i }}]" data-no-repeat="ways" aria-label="Way {{ $i + 1 }}">
                                @if ($i > 0)
                                    <option value="">— no more —</option>
                                @endif
                                @foreach (\App\Models\Share::CHANNELS as $key => $name)
                                    <option value="{{ $key }}" @selected(old("ways.$i", $defaultWays[$i]) === $key)>
                                        {{ $name }}{{ $key !== 'email' && ! $twilio->isConfigured($key) ? ' (not set up yet: skipped)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endfor

                    <label for="wait_minutes">Wait for an answer</label>
                    <div class="inline">
                        <input type="number" id="wait_minutes" name="wait_minutes" min="1" max="1440" value="{{ old('wait_minutes', 10) }}">
                        <span>minutes, then ask the next</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn">Start</button>
                    </div>
                </form>
                <script>
                    // The same person (or way) can't be picked twice: grey it out in the other rows.
                    (function () {
                        ['people', 'ways'].forEach(function (group) {
                            var selects = document.querySelectorAll('select[data-no-repeat="' + group + '"]');
                            function refresh() {
                                selects.forEach(function (sel) {
                                    var takenElsewhere = Array.prototype.filter.call(selects, function (o) { return o !== sel && o.value; })
                                        .map(function (o) { return o.value; });
                                    Array.prototype.forEach.call(sel.options, function (opt) {
                                        opt.disabled = opt.value !== '' && takenElsewhere.indexOf(opt.value) !== -1;
                                    });
                                    if (sel.selectedOptions[0] && sel.selectedOptions[0].disabled) sel.value = '';
                                });
                            }
                            selects.forEach(function (sel) { sel.addEventListener('change', refresh); });
                            refresh();
                        });
                    })();
                </script>
            </details>
        @endif
    @endif
</div>
