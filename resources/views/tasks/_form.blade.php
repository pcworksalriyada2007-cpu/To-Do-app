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
           placeholder="e.g. I open Claude on my phone">
    <div class="hint">The reminder itself comes in a later step. For now this is saved with the task.</div>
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
    <b>After remind</b>: done when the reminder is sent (reminders come in a later step).
    <b>When I click</b>: you press "Mark done".
    <b>When I see it</b>: done when you open the task.
</div>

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

        function update() {
            const checked = document.querySelector('input[name="type"]:checked');
            const type = fixedType || (checked ? checked.value : 'have_to_do');
            document.querySelectorAll('[data-for]').forEach(el => {
                el.hidden = el.dataset.for !== type;
            });
            label.textContent = type === 'blank_sheet' ? 'Note' : 'Description';
        }

        // When creating: change the default "Mark done" with the type, until the user picks one.
        const defaults = @json(\App\Models\Task::DEFAULT_DONE_MODE);
        let doneTouched = @json(old('done_mode') !== null);
        document.querySelectorAll('input[name="done_mode"]').forEach(r =>
            r.addEventListener('change', () => { doneTouched = true; }));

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
