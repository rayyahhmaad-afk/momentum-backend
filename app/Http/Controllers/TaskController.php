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
            'title' => 'required|string|max:255',
            'deadline' => 'nullable|date',
            'status' => 'nullable|in:Todo,Done',
        ]);

        $task = $request->user()->tasks()->create([
            'title' => $request->title,
            'deadline' => $request->deadline,
            'status' => $request->status ?? 'Todo',
        ]);

        return response()->json($task, 201);
    }

    public function update(Request $request, Task $task)
    {
        if ($task->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'deadline' => 'nullable|date',
            'status' => 'nullable|in:Todo,Done',
        ]);

        $task->update([
            'title' => $request->title,
            'deadline' => $request->deadline,
            'status' => $request->status ?? $task->status,
        ]);

        return response()->json($task);
    }

    public function destroy(Request $request, Task $task)
    {
        if ($task->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $task->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    public function toggle(Request $request, Task $task)
    {
        if ($task->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $task->status = $task->status === 'Done' ? 'Todo' : 'Done';
        $task->save();

        return response()->json($task);
    }
}
