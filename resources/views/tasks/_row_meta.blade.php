{{-- One line of small facts under a task on the home page, joined with " · ". --}}
@php
    $zap = '<svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" style="color:var(--zap)"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>';
    $clock = '<svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
    $parts = [];
    if ($task->isTodo() && $task->verb) {
        $parts[] = '<span class="ic">'.$zap.e('When: '.$task->verb).'</span>';
    }
    if ($task->isBlankSheet()) {
        $parts[] = e('Blank sheet');
    }
    if ($task->description && ! $task->items_count) {
        $parts[] = e(\Illuminate\Support\Str::limit($task->description, 40));
    }
    if ($task->due_date) {
        $parts[] = e('Due '.$task->due_date->format('M j'));
    }
    if ($task->next_reminder_at && ! $task->is_done) {
        $parts[] = '<span class="ic">'.$clock.e(\Illuminate\Support\Carbon::parse($task->next_reminder_at)->diffForHumans()).'</span>';
    }
@endphp
@if ($parts)
    <div class="sub">{!! implode(' &middot; ', $parts) !!}</div>
@endif
