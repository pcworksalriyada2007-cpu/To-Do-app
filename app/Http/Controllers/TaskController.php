<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = $request->user()->tasks()
            ->orderBy('is_done')
            ->orderByRaw('due_date IS NULL, due_date')
            ->latest()
            ->get();

        return view('tasks.index', compact('tasks'));
    }

    public function create()
    {
        return view('tasks.create', ['task' => new Task(['priority' => 'medium'])]);
    }

    public function store(Request $request)
    {
        $request->user()->tasks()->create($this->validated($request));

        return redirect()->route('tasks.index')->with('status', 'Task created.');
    }

    public function show(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);

        return redirect()->route('tasks.edit', $task);
    }

    public function edit(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);

        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->update($this->validated($request));

        return redirect()->route('tasks.index')->with('status', 'Task updated.');
    }

    public function toggle(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->update(['is_done' => ! $task->is_done]);

        return redirect()->route('tasks.index');
    }

    public function destroy(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        $task->delete();

        return redirect()->route('tasks.index')->with('status', 'Task deleted.');
    }

    /** Stop users from seeing or changing other users' tasks. */
    private function ensureOwner(Request $request, Task $task): void
    {
        abort_unless($task->user_id === $request->user()->id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
        ]);

        $data['is_done'] = $request->boolean('is_done');

        return $data;
    }
}
