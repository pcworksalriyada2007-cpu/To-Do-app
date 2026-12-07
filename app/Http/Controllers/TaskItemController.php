<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskItem;
use Illuminate\Http\Request;

/** Items inside a MENU task. */
class TaskItemController extends Controller
{
    public function store(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        abort_unless($task->isMenu(), 404);

        $data = $request->validate(['title' => ['required', 'string', 'max:255']]);
        $data['position'] = (int) $task->items()->max('position') + 1;
        $task->items()->create($data);

        return redirect()->route('tasks.edit', $task);
    }

    public function toggle(Request $request, Task $task, TaskItem $item)
    {
        $this->ensureOwner($request, $task);
        $item->update(['is_done' => ! $item->is_done]);

        return back(fallback: route('tasks.edit', $task));
    }

    public function destroy(Request $request, Task $task, TaskItem $item)
    {
        $this->ensureOwner($request, $task);
        $item->delete();

        return redirect()->route('tasks.edit', $task);
    }
}
