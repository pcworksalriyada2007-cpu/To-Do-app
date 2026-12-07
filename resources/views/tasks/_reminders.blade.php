@php($units = \App\Models\Reminder::UNITS)

<div class="card" style="margin-bottom:16px">
    <strong>Reminders</strong>

    @if ($task->verbIsThisApp())
        <div class="meta">Also: when you open this app, this task shows at the top of your list.</div>
    @elseif ($task->isHaveToDo() && $task->trigger)
        <div class="meta">Also: when {{ $task->trigger->name }} &mdash; set up the phone link in <a href="{{ route('triggers.index') }}">Triggers</a>.</div>
    @endif

    <ul class="items">
        @forelse ($task->reminders as $reminder)
            <li class="{{ $reminder->isFinished() ? 'done' : '' }}">
                <span>
                    {{ $reminder->describe() }}
                    <br>
                    <small class="meta">
                        @if ($reminder->next_at)
                            Next: {{ $reminder->next_at->format('D M j, H:i') }} ({{ $reminder->next_at->diffForHumans() }})
                        @else
                            Finished
                        @endif
                        @if ($reminder->sent_count)
                            &middot; sent {{ $reminder->sent_count }} {{ str('time')->plural($reminder->sent_count) }}
                        @endif
                    </small>
                </span>
                <form method="POST" action="{{ route('tasks.reminders.destroy', [$task, $reminder]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-light btn-sm" title="Remove reminder">&times;</button>
                </form>
            </li>
        @empty
            <li class="meta">No reminders yet.</li>
        @endforelse
    </ul>

    <details {{ $errors->hasAny(['kind', 'remind_at', 'every_value', 'every_unit', 'every_from', 'offsets', 'offsets.*']) ? 'open' : '' }}>
        <summary class="btn btn-sm" style="display:inline-block">+ Add reminder</summary>

        @if ($errors->any())
            <div class="errors" style="margin-top:12px">
                <ul style="margin:0; padding-left:18px">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('tasks.reminders.store', $task) }}" id="reminder-form">
            @csrf
            @php($kind = old('kind', 'once'))

            <div class="radios" style="margin-top:8px">
                @foreach (\App\Models\Reminder::KINDS as $key => $name)
                    <label><input type="radio" name="kind" value="{{ $key }}" @checked($kind === $key)> {{ $name }}</label>
                @endforeach
            </div>

            <div data-kind="once">
                <label for="remind_at">At</label>
                <input type="datetime-local" id="remind_at" name="remind_at" value="{{ old('remind_at') }}">
            </div>

            <div data-kind="every">
                <label>Every</label>
                <div class="inline">
                    <input type="number" name="every_value" min="1" max="1000" value="{{ old('every_value', 1) }}">
                    <select name="every_unit">
                        @foreach ($units as $unit)
                            <option value="{{ $unit }}" @selected(old('every_unit', 'day') === $unit)>{{ $unit }}(s)</option>
                        @endforeach
                    </select>
                </div>
                <label for="every_from">Starting at <span class="meta">(empty = one period from now)</span></label>
                <input type="datetime-local" id="every_from" name="every_from" value="{{ old('every_from') }}">
            </div>

            <div data-kind="in_and_in">
                <label>Remind me&hellip; <span class="meta">(counted from now)</span></label>
                @for ($i = 0; $i < 3; $i++)
                    <div class="inline" style="margin-bottom:6px">
                        <span style="min-width:40px">{{ $i === 0 ? 'in' : 'and in' }}</span>
                        <input type="number" name="offsets[{{ $i }}][value]" min="1" max="1000"
                               value="{{ old("offsets.$i.value", [1, 3, null][$i]) }}">
                        <select name="offsets[{{ $i }}][unit]">
                            @foreach ($units as $unit)
                                <option value="{{ $unit }}" @selected(old("offsets.$i.unit", 'hour') === $unit)>{{ $unit }}(s)</option>
                            @endforeach
                        </select>
                    </div>
                @endfor
                <div class="hint">Leave a row empty if you don't need it.</div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Save reminder</button>
            </div>
        </form>
    </details>

    <div class="hint">Reminders are sent by email when their time comes.</div>
</div>

<script>
    (function () {
        const form = document.getElementById('reminder-form');
        function update() {
            const kind = form.querySelector('input[name="kind"]:checked').value;
            form.querySelectorAll('[data-kind]').forEach(el => {
                const on = el.dataset.kind === kind;
                el.hidden = !on;
                // Hidden fields are not sent, so they can't cause errors.
                el.querySelectorAll('input, select').forEach(i => i.disabled = !on);
            });
        }
        form.querySelectorAll('input[name="kind"]').forEach(r => r.addEventListener('change', update));
        update();
    })();
</script>
