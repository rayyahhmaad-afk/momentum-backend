<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Models\HabitCompletion;
use Illuminate\Http\Request;

class HabitController extends Controller
{
    public function index(Request $request)
    {
        $today = $request->query('date', date('Y-m-d'));

        $habits = $request->user()->habits()->with(['completions' => function($query) use ($today) {
            $query->where('completed_date', $today);
        }])->get();

        // Transform to include a boolean 'completed_today'
        $habits->transform(function ($habit) {
            $habit->completed_today = $habit->completions->isNotEmpty();
            unset($habit->completions); // hide relations if needed, or keep it
            return $habit;
        });

        return response()->json($habits);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'color' => 'nullable|string|max:50',
        ]);

        $habit = $request->user()->habits()->create([
            'title' => $request->title,
            'color' => $request->color,
        ]);

        $habit->completed_today = false;

        return response()->json($habit, 201);
    }

    public function update(Request $request, Habit $habit)
    {
        // Ensure user owns the habit
        if ($habit->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'color' => 'nullable|string|max:50',
        ]);

        $habit->update([
            'title' => $request->title,
            'color' => $request->color,
        ]);

        return response()->json($habit);
    }

    public function destroy(Request $request, Habit $habit)
    {
        if ($habit->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $habit->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    public function toggle(Request $request, Habit $habit)
    {
        if ($habit->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $date = $request->input('date', date('Y-m-d'));

        $completion = $habit->completions()->where('completed_date', $date)->first();

        if ($completion) {
            // Already completed, so uncheck it
            $completion->delete();
            return response()->json(['completed' => false, 'date' => $date]);
        } else {
            // Not completed, so check it
            $habit->completions()->create(['completed_date' => $date]);
            return response()->json(['completed' => true, 'date' => $date]);
        }
    }
}
