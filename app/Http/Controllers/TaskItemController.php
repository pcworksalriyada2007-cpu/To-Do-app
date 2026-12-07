<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskItem;
use Illuminate\Http\Request;

/** Items of a to do list. */
class TaskItemController extends Controller
{
    public function store(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);
        abort_unless($task->isTodo(), 404);

        $data = $request->validate(['title' => ['required', 'string', 'max:255']]);
        $data['position'] = (int) $task->items()->max('position') + 1;
        $task->items()->create($data);

        return redirect()->route('tasks.show', $task);
    }

    public function toggle(Request $request, Task $task, TaskItem $item)
    {
        $this->ensureOwner($request, $task);
        $item->update(['is_done' => ! $item->is_done]);
        $task->syncDoneWithItems(itemOpened: ! $item->is_done); // last item ticked -> list done

        return back(fallback: route('tasks.show', $task));
    }

    public function destroy(Request $request, Task $task, TaskItem $item)
    {
        $this->ensureOwner($request, $task);
        $item->delete();
        $task->syncDoneWithItems(itemOpened: false); // removing the last open item finishes the list

        return redirect()->route('tasks.show', $task);
    }
}
