<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Timer reminders of a task: Once, Every…, In… and in… */
class ReminderController extends Controller
{
    private const MAX_PER_TASK = 10;

    public function store(Request $request, Task $task)
    {
        $this->ensureOwner($request, $task);

        if ($task->reminders()->count() >= self::MAX_PER_TASK) {
            throw ValidationException::withMessages(['kind' => 'A task can have at most '.self::MAX_PER_TASK.' reminders.']);
        }

        $kind = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Reminder::KINDS))],
        ])['kind'];

        $now = now();
        $units = Rule::in(Reminder::UNITS);

        $attributes = match ($kind) {
            Reminder::ONCE => $this->once($request, $now),
            Reminder::EVERY => $this->every($request, $now, $units),
            Reminder::IN_AND_IN => $this->inAndIn($request, $now, $units),
        };

        $task->reminders()->create(['kind' => $kind] + $attributes);

        return redirect()->route('tasks.show', $task)->with('status', 'Reminder added.');
    }

    public function destroy(Request $request, Task $task, Reminder $reminder)
    {
        $this->ensureOwner($request, $task);
        $reminder->delete();

        return redirect()->route('tasks.show', $task)->with('status', 'Reminder removed.');
    }

    private function once(Request $request, Carbon $now): array
    {
        $data = $request->validate([
            'remind_at' => ['required', 'date', 'after:now'],
        ], ['remind_at.after' => 'The reminder time must be in the future.']);

        $at = Carbon::parse($data['remind_at']);

        return ['remind_at' => $at, 'next_at' => $at];
    }

    private function every(Request $request, Carbon $now, $units): array
    {
        $data = $request->validate([
            'every_value' => ['required', 'integer', 'min:1', 'max:1000'],
            'every_unit' => ['required', $units],
            'every_from' => ['nullable', 'date'],
        ]);

        $value = (int) $data['every_value'];
        $unit = $data['every_unit'];

        // No start time: the first reminder is one period from now.
        $from = isset($data['every_from'])
            ? Carbon::parse($data['every_from'])
            : Reminder::addUnits($now, $value, $unit);

        $reminder = new Reminder([
            'kind' => Reminder::EVERY, 'remind_at' => $from, 'every_value' => $value, 'every_unit' => $unit,
        ]);

        return [
            'remind_at' => $from,
            'every_value' => $value,
            'every_unit' => $unit,
            'next_at' => $from->gt($now) ? $from : $reminder->nextTimeAfter($now),
        ];
    }

    private function inAndIn(Request $request, Carbon $now, $units): array
    {
        $request->validate([
            'offsets' => ['required', 'array', 'max:5'],
            'offsets.*.value' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'offsets.*.unit' => ['nullable', $units],
        ]);

        $offsets = collect($request->input('offsets'))
            ->filter(fn ($o) => ! empty($o['value']) && ! empty($o['unit']))
            ->map(fn ($o) => ['value' => (int) $o['value'], 'unit' => $o['unit']])
            ->values();

        if ($offsets->isEmpty()) {
            throw ValidationException::withMessages(['offsets' => 'Fill at least one "in …" time.']);
        }

        $times = $offsets
            ->map(fn ($o) => Reminder::addUnits($now, $o['value'], $o['unit']))
            ->sort()
            ->values();

        return [
            'offsets' => $offsets->all(),
            'times' => $times->map(fn ($t) => $t->toDateTimeString())->all(),
            'next_at' => $times->first(),
        ];
    }
}
