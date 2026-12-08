<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Models\Task;
use Illuminate\Support\Carbon;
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
            ->with('items')
            ->withCount([
                'items',
                'items as done_items_count' => fn ($q) => $q->where('is_done', true),
            ])
            ->withMin(['reminders as next_reminder_at' => fn ($q) => $q->whereNotNull('next_at')], 'next_at')
            ->orderBy('is_done')
            ->orderByRaw('due_date IS NULL, due_date')
            ->latest()
            ->get();

        // "Remind me when I open this app": show these tasks at the top.
        $openAppTasks = $request->user()->tasks()
            ->where('type', Task::TODO)
            ->where('is_done', false)
            ->whereNotNull('verb')
            ->get()
            ->filter(fn (Task $t) => $t->verbIsThisApp())
            ->values();

        foreach ($openAppTasks as $t) {
            $t->increment('reminded_count');
            $t->markReminded(); // "After remind" tasks become done now
        }

        return view('tasks.index', compact('tasks', 'type', 'openAppTasks'));
    }

    public function create(Request $request)
    {
        $type = array_key_exists($request->query('type', ''), Task::TYPES)
            ? $request->query('type')
            : Task::TODO;

        return view('tasks.create', ['task' => new Task([
            'type' => $type,
            'done_mode' => Task::DEFAULT_DONE_MODE[$type],
            'delete_rule' => Task::DEFAULT_DELETE[$type][0],
            'delete_count' => Task::DEFAULT_DELETE[$type][1],
            'priority' => 'medium',
        ])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, creating: true);

        $task = $request->user()->tasks()->create($data);
        $task->syncTrigger();

        if ($task->isTodo()) {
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

        // Coming back to the page right after pressing "Mark done / not done" is not a new visit.
        // Without this, "When I see it" would mark the task done again at once, so the button would seem broken.
        $justToggled = $request->session()->get('just_toggled') === $task->id;

        $wasDone = $task->is_done;
        if (! $justToggled) {
            // Opening the task page counts as one reading (for "once read" / "after N readings").
            $task->increment('read_count');

            // "When I see it": opening this page marks the task done.
            $task->markSeen();
        }
        $justMarkedDone = ! $wasDone && $task->is_done;

        $task->load('items', 'reminders', 'shares.contact', 'helpChains.steps.contact', 'helpChains.steps.share');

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
        $task->syncTrigger();

        return redirect()->route('tasks.show', $task)->with('status', 'Task updated.');
    }

    public function toggle(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->update(['is_done' => ! $task->is_done]);

        $back = back(fallback: route('tasks.index'))->with('just_toggled', $task->id);
        if (! $task->is_done && $task->done_mode === Task::DONE_ON_SEE) {
            $back->with('status', 'Marked as not done. This task is "Mark done: When I see it", so it will be done again the next time you open it. To keep it open, change "Mark done" in Edit.');
        }

        return $back;
    }

    public function destroy(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->delete();

        return redirect()->route('tasks.index')->with('status', 'Task moved to the trash. You can restore it for '.Task::TRASH_DAYS.' days.');
    }

    public function trash(Request $request)
    {
        $tasks = $request->user()->tasks()->onlyTrashed()->latest('deleted_at')->get();

        return view('tasks.trash', compact('tasks'));
    }

    public function restore(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        abort_unless($task->trashed(), 404);

        $wasAuto = $task->auto_deleted;
        $task->restoreFromTrash();

        return redirect()->route('tasks.show', $task)->with('status', $wasAuto
            ? 'Task restored. Auto-delete is now off for it (set a new rule in Edit if you want).'
            : 'Task restored.');
    }

    public function forceDestroy(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        abort_unless($task->trashed(), 404);

        $task->forceDelete();

        return redirect()->route('tasks.trash')->with('status', 'Task deleted for good.');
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
        if ($type !== Task::TODO) {
            $data['verb'] = null; // only a to do list has a verb
        }

        $data += $this->validatedDeleteRule($request, $type, $creating, $task);

        // No choice sent: new task gets its type's default, an edited task keeps its current way.
        $data['done_mode'] ??= $creating ? Task::DEFAULT_DONE_MODE[$type] : $task->done_mode;

        $data['is_done'] = $request->boolean('is_done');

        return $data;
    }

    /** The delete rule fields: delete_rule, delete_count, delete_at. */
    private function validatedDeleteRule(Request $request, string $type, bool $creating, ?Task $task): array
    {
        if (! $request->filled('delete_rule')) {
            // Not sent: new task gets its type's default, an edited task keeps its rule.
            return $creating
                ? ['delete_rule' => Task::DEFAULT_DELETE[$type][0], 'delete_count' => Task::DEFAULT_DELETE[$type][1], 'delete_at' => null]
                : [];
        }

        $data = $request->validate([
            'delete_rule' => ['required', Rule::in(Task::DELETE_RULES_BY_TYPE[$type])],
            'delete_count' => [
                Rule::requiredIf(in_array($request->input('delete_rule'), [Task::DELETE_AFTER_REMINDERS, Task::DELETE_AFTER_READINGS])),
                'nullable', 'integer', 'min:1', 'max:1000',
            ],
            'delete_timer' => [Rule::requiredIf($request->input('delete_rule') === Task::DELETE_TIMER), 'nullable', Rule::in(['period', 'date'])],
            'delete_after_value' => [Rule::requiredIf($request->input('delete_timer') === 'period'), 'nullable', 'integer', 'min:1', 'max:1000'],
            'delete_after_unit' => [Rule::requiredIf($request->input('delete_timer') === 'period'), 'nullable', Rule::in(Reminder::UNITS)],
            'delete_on' => [Rule::requiredIf($request->input('delete_timer') === 'date'), 'nullable', 'date', 'after:now'],
        ], [
            'delete_rule.in' => 'This delete rule is not available for this type of task.',
            'delete_on.after' => 'The delete date must be in the future.',
        ]);

        $rule = $data['delete_rule'];
        $result = ['delete_rule' => $rule, 'delete_count' => null, 'delete_at' => null];

        if (in_array($rule, [Task::DELETE_AFTER_REMINDERS, Task::DELETE_AFTER_READINGS])) {
            $result['delete_count'] = (int) $data['delete_count'];
        }

        if ($rule === Task::DELETE_TIMER) {
            // "After a period" is counted from when the task was created.
            $result['delete_at'] = $data['delete_timer'] === 'date'
                ? Carbon::parse($data['delete_on'])
                : Reminder::addUnits($task?->created_at ?? now(), (int) $data['delete_after_value'], $data['delete_after_unit']);
        }

        return $result;
    }
}
