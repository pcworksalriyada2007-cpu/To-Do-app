@if ($errors->any())
    <div class="errors">
        <ul style="margin:0; padding-left:18px">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<label for="title">Title</label>
<input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" required maxlength="255">

<label for="description">Description</label>
<textarea id="description" name="description" rows="4">{{ old('description', $task->description) }}</textarea>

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

<div class="check" style="margin-top:12px">
    <input type="checkbox" id="is_done" name="is_done" value="1" @checked(old('is_done', $task->is_done))>
    <label for="is_done">Done</label>
</div>
