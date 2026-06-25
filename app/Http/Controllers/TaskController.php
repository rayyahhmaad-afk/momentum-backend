<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = $request->user()->tasks()->orderBy('created_at', 'desc')->get();
        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'    => 'required|string|max:255',
            'deadline' => 'nullable|date',
            'status'   => 'nullable|in:Todo,In Progress,Done',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        $task = $request->user()->tasks()->create([
            'title'    => $request->title,
            'deadline' => $request->deadline ?: null,
            'status'   => $request->status   ?? 'Todo',
            'priority' => $request->priority  ?? 'medium',
        ]);

        return response()->json($task, 201);
    }

    public function update(Request $request, Task $task)
    {
        if ($task->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title'    => 'required|string|max:255',
            'deadline' => 'nullable|date',
            'status'   => 'nullable|in:Todo,In Progress,Done',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        $task->update([
            'title'    => $request->title,
            'deadline' => $request->deadline ?: null,
            'status'   => $request->status   ?? $task->status,
            'priority' => $request->priority  ?? $task->priority,
        ]);

        return response()->json($task->fresh());
    }

    public function destroy(Request $request, Task $task)
    {
        if ($task->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $task->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    /**
     * Cycle: Todo -> In Progress -> Done -> Todo
     */
    public function toggle(Request $request, Task $task)
    {
        if ($task->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $next = match ($task->status) {
            'Todo'        => 'In Progress',
            'In Progress' => 'Done',
            'Done'        => 'Todo',
            default       => 'Todo',
        };

        $task->status = $next;
        $task->save();

        return response()->json($task->fresh());
    }
}
