<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Stop users from seeing or changing other users' tasks. */
    protected function ensureOwner(Request $request, Task $task): void
    {
        abort_unless($task->user_id === $request->user()->id, 404);
    }
}
