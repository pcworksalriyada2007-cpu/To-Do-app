<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type');
        if (! array_key_exists($type ?? '', Task::TYPES)) {
            $type = null;
        }

        $tasks = $request->user()->tasks()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->withCount([
                'items',
                'items as done_items_count' => fn ($q) => $q->where('is_done', true),
            ])
            ->withMin(['reminders as next_reminder_at' => fn ($q) => $q->whereNotNull('next_at')], 'next_at')
            ->orderBy('is_done')
            ->orderByRaw('due_date IS NULL, due_date')
            ->latest()
            ->get();

        return view('tasks.index', compact('tasks', 'type'));
    }

    public function create(Request $request)
    {
        $type = array_key_exists($request->query('type', ''), Task::TYPES)
            ? $request->query('type')
            : Task::HAVE_TO_DO;

        return view('tasks.create', ['task' => new Task([
            'type' => $type,
            'done_mode' => Task::DEFAULT_DONE_MODE[$type],
            'priority' => 'medium',
        ])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, creating: true);

        $task = $request->user()->tasks()->create($data);

        if ($task->isMenu()) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $request->input('items'));
            $position = 0;
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $task->items()->create(['title' => mb_substr($line, 0, 255), 'position' => $position++]);
                }
            }
        }

        return redirect()->route('tasks.index')->with('status', $task->typeName().' created.');
    }

    public function show(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);

        // "When I see it": opening this page marks the task done.
        $wasDone = $task->is_done;
        $task->markSeen();
        $justMarkedDone = ! $wasDone && $task->is_done;

        $task->load('items', 'reminders');

        return view('tasks.show', compact('task', 'justMarkedDone'));
    }

    public function edit(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);

        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->update($this->validated($request, creating: false, task: $task));

        return redirect()->route('tasks.show', $task)->with('status', 'Task updated.');
    }

    public function toggle(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->update(['is_done' => ! $task->is_done]);

        return back(fallback: route('tasks.index'));
    }

    public function destroy(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->delete();

        return redirect()->route('tasks.index')->with('status', 'Task deleted.');
    }

    private function validated(Request $request, bool $creating, ?Task $task = null): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'verb' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'done_mode' => ['nullable', Rule::in(array_keys(Task::DONE_MODES))],
        ];

        // The type is chosen once, when the task is created.
        if ($creating) {
            $rules['type'] = ['required', Rule::in(array_keys(Task::TYPES))];
            $rules['items'] = ['nullable', 'string'];
        }

        $data = $request->validate($rules);
        unset($data['items']);

        $type = $creating ? $data['type'] : $task->type;
        if ($type !== Task::HAVE_TO_DO) {
            $data['verb'] = null; // only HAVE TO DO has a verb
        }

        // No choice sent: new task gets its type's default, an edited task keeps its current way.
        $data['done_mode'] ??= $creating ? Task::DEFAULT_DONE_MODE[$type] : $task->done_mode;

        $data['is_done'] = $request->boolean('is_done');

        return $data;
    }
}
