@if ($errors->any())
    <div class="errors">
        <ul style="margin:0; padding-left:18px">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php($currentType = old('type', $task->type))

@if (! $task->exists)
    <label>Type</label>
    <div class="types">
        <label>
            <input type="radio" name="type" value="menu" @checked($currentType === 'menu')>Menu
            <small>A list of items</small>
        </label>
        <label>
            <input type="radio" name="type" value="have_to_do" @checked($currentType === 'have_to_do')>Have to do
            <small>Do it when something happens</small>
        </label>
        <label>
            <input type="radio" name="type" value="blank_sheet" @checked($currentType === 'blank_sheet')>Blank sheet
            <small>A note to read later</small>
        </label>
    </div>
@else
    <p class="meta">Type: <span class="badge t-{{ $task->type }}">{{ $task->typeName() }}</span></p>
@endif

<label for="title">Title</label>
<input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" required maxlength="255">

<div data-for="have_to_do">
    <label for="verb">Remind me when&hellip;</label>
    <input type="text" id="verb" name="verb" value="{{ old('verb', $task->verb) }}" maxlength="255"
           placeholder="e.g. I open Claude" list="verb-suggestions">
    <datalist id="verb-suggestions">
        <option value="I open this app">
        @foreach (auth()->user()->triggers()->orderBy('name')->pluck('name') as $name)
            <option value="{{ $name }}">
        @endforeach
    </datalist>
    <div class="hint">
        <b>I open this app</b>: the task shows at the top when you open To Do.
        Anything else (e.g. <b>I open Claude</b>) gets a link for your phone: see <a href="{{ route('triggers.index') }}">Triggers</a>.
    </div>
</div>

@if (! $task->exists)
    <div data-for="menu">
        <label for="items">Items (one per line)</label>
        <textarea id="items" name="items" rows="5" placeholder="Milk&#10;Bread&#10;Eggs">{{ old('items') }}</textarea>
    </div>
@endif

<label for="description" data-label-for="description">{{ $currentType === 'blank_sheet' ? 'Note' : 'Description' }}</label>
<textarea id="description" name="description" rows="{{ $currentType === 'blank_sheet' ? 8 : 4 }}">{{ old('description', $task->description) }}</textarea>

<label for="due_date">Due date</label>
<input type="date" id="due_date" name="due_date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}">

<label for="priority">Priority</label>
<select id="priority" name="priority">
    @foreach (\App\Models\Task::PRIORITIES as $priority)
        <option value="{{ $priority }}" @selected(old('priority', $task->priority) === $priority)>
            {{ ucfirst($priority) }}
        </option>
    @endforeach
</select>

<label>Mark done</label>
<div class="radios">
    @foreach (\App\Models\Task::DONE_MODES as $mode => $modeName)
        <label>
            <input type="radio" name="done_mode" value="{{ $mode }}" @checked(old('done_mode', $task->done_mode) === $mode)>
            {{ $modeName }}
        </label>
    @endforeach
</div>
<div class="hint">
    <b>After remind</b>: done when a reminder is sent.
    <b>When I click</b>: you press "Mark done".
    <b>When I see it</b>: done when you open the task.
</div>

@php($rule = old('delete_rule', $task->delete_rule))
@php($timerMode = old('delete_timer', 'date'))
<label for="delete_rule">Auto delete</label>
<select id="delete_rule" name="delete_rule">
    @foreach (\App\Models\Task::DELETE_RULES as $key => $ruleName)
        <option value="{{ $key }}" @selected($rule === $key)
                data-types="{{ collect(\App\Models\Task::DELETE_RULES_BY_TYPE)->filter(fn ($rules) => in_array($key, $rules))->keys()->join(' ') }}">
            {{ $ruleName }}
        </option>
    @endforeach
</select>

<div data-rule="after_reminders after_readings" class="inline" style="margin-top:8px">
    <span>N =</span>
    <input type="number" name="delete_count" min="1" max="1000" value="{{ old('delete_count', $task->delete_count ?? 5) }}">
</div>

<div data-rule="timer" style="margin-top:8px">
    <div class="radios">
        <label><input type="radio" name="delete_timer" value="date" @checked($timerMode === 'date')> On a date</label>
        <label><input type="radio" name="delete_timer" value="period" @checked($timerMode === 'period')> After a period</label>
    </div>
    <div data-timer="date" style="margin-top:6px">
        <input type="datetime-local" name="delete_on"
               value="{{ old('delete_on', $task->delete_at?->format('Y-m-d\TH:i')) }}">
    </div>
    <div data-timer="period" class="inline" style="margin-top:6px">
        <span>after</span>
        <input type="number" name="delete_after_value" min="1" max="1000" value="{{ old('delete_after_value', 7) }}">
        <select name="delete_after_unit">
            @foreach (\App\Models\Reminder::UNITS as $unit)
                <option value="{{ $unit }}" @selected(old('delete_after_unit', 'day') === $unit)>{{ $unit }}(s)</option>
            @endforeach
        </select>
        <span class="meta">from when the task was created</span>
    </div>
</div>
<div class="hint">Deleted tasks go to the Trash for {{ \App\Models\Task::TRASH_DAYS }} days, so you can bring them back.</div>

<div class="check" style="margin-top:12px">
    <input type="checkbox" id="is_done" name="is_done" value="1" @checked(old('is_done', $task->is_done))>
    <label for="is_done">Done</label>
</div>

<script>
    // Show only the fields that belong to the chosen type.
    (function () {
        const fixedType = @json($task->exists ? $task->type : null);
        const radios = document.querySelectorAll('input[name="type"]');
        const label = document.querySelector('[data-label-for="description"]');

        function currentType() {
            const checked = document.querySelector('input[name="type"]:checked');
            return fixedType || (checked ? checked.value : 'have_to_do');
        }

        function update() {
            const type = currentType();
            document.querySelectorAll('[data-for]').forEach(el => {
                el.hidden = el.dataset.for !== type;
            });
            label.textContent = type === 'blank_sheet' ? 'Note' : 'Description';
            updateDelete(type);
        }

        // When creating: change the default "Mark done" with the type, until the user picks one.
        const defaults = @json(\App\Models\Task::DEFAULT_DONE_MODE);
        let doneTouched = @json(old('done_mode') !== null);
        document.querySelectorAll('input[name="done_mode"]').forEach(r =>
            r.addEventListener('change', () => { doneTouched = true; }));

        // Auto delete: only the rules of this type, and only the fields of the chosen rule.
        const deleteDefaults = @json(\App\Models\Task::DEFAULT_DELETE);
        const ruleSelect = document.getElementById('delete_rule');

        function updateDelete(type) {
            ruleSelect.querySelectorAll('option').forEach(o => {
                const ok = o.dataset.types.split(' ').includes(type);
                o.hidden = !ok;
                o.disabled = !ok;
            });
            if (ruleSelect.selectedOptions[0].disabled) {
                ruleSelect.value = deleteDefaults[type][0];
            }
            const rule = ruleSelect.value;
            document.querySelectorAll('[data-rule]').forEach(el => {
                el.hidden = !el.dataset.rule.split(' ').includes(rule);
            });
            const timer = (document.querySelector('input[name="delete_timer"]:checked') || {}).value;
            document.querySelectorAll('[data-timer]').forEach(el => { el.hidden = el.dataset.timer !== timer; });
            // Send only the fields that are shown.
            document.querySelectorAll('[data-rule] input, [data-rule] select').forEach(i => {
                i.disabled = i.closest('[hidden]') !== null;
            });
        }
        ruleSelect.addEventListener('change', () => updateDelete(currentType()));
        document.querySelectorAll('input[name="delete_timer"]').forEach(r =>
            r.addEventListener('change', () => updateDelete(currentType())));

        radios.forEach(r => r.addEventListener('change', () => {
            if (!doneTouched) {
                const want = defaults[r.value];
                const target = document.querySelector('input[name="done_mode"][value="' + want + '"]');
                if (target) target.checked = true;
            }
            update();
        }));
        update();
    })();
</script>
