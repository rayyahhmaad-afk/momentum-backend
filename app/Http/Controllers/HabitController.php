<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Models\HabitCompletion;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HabitController extends Controller
{
    public function index(Request $request)
    {
        $today = $request->query('date', date('Y-m-d'));

        $habits = $request->user()->habits()->with('completions')->get();

        $habits->transform(function ($habit) use ($today) {
            // completed today?
            $habit->completed_today = $habit->completions
                ->where('completed_date', $today)
                ->isNotEmpty();

            // completion_rate: % of days since creation that habit was completed
            $createdAt   = Carbon::parse($habit->created_at);
            $totalDays   = max(1, $createdAt->diffInDays(Carbon::today()) + 1);
            $totalDone   = $habit->completions->count();
            $habit->completion_rate = min(100, round(($totalDone / $totalDays) * 100));

            // streak: consecutive days ending today (or yesterday)
            $dates = $habit->completions
                ->pluck('completed_date')
                ->map(fn($d) => Carbon::parse($d)->toDateString())
                ->toArray();

            $streak    = 0;
            $checkDate = Carbon::today();

            if (in_array($checkDate->toDateString(), $dates)) {
                $streak++;
                $checkDate->subDay();
                while (in_array($checkDate->toDateString(), $dates)) {
                    $streak++;
                    $checkDate->subDay();
                }
            } elseif (in_array(Carbon::yesterday()->toDateString(), $dates)) {
                $checkDate = Carbon::yesterday();
                $streak++;
                $checkDate->subDay();
                while (in_array($checkDate->toDateString(), $dates)) {
                    $streak++;
                    $checkDate->subDay();
                }
            }

            $habit->streak = $streak;

            unset($habit->completions);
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

        $habit->completed_today   = false;
        $habit->completion_rate   = 0;
        $habit->streak            = 0;

        return response()->json($habit, 201);
    }

    public function update(Request $request, Habit $habit)
    {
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

        return response()->json($habit->fresh());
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

        $date       = $request->input('date', date('Y-m-d'));
        $completion = $habit->completions()->where('completed_date', $date)->first();

        if ($completion) {
            $completion->delete();
            $completed = false;
        } else {
            $habit->completions()->create(['completed_date' => $date]);
            $completed = true;
        }

        // Recalculate streak and completion_rate
        $createdAt   = Carbon::parse($habit->created_at);
        $totalDays   = max(1, $createdAt->diffInDays(Carbon::today()) + 1);
        $totalDone   = $habit->completions()->count();
        $completion_rate = min(100, round(($totalDone / $totalDays) * 100));

        $dates = $habit->completions()
            ->pluck('completed_date')
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $streak    = 0;
        $checkDate = Carbon::today();

        if (in_array($checkDate->toDateString(), $dates)) {
            $streak++;
            $checkDate->subDay();
            while (in_array($checkDate->toDateString(), $dates)) {
                $streak++;
                $checkDate->subDay();
            }
        } elseif (in_array(Carbon::yesterday()->toDateString(), $dates)) {
            $checkDate = Carbon::yesterday();
            $streak++;
            $checkDate->subDay();
            while (in_array($checkDate->toDateString(), $dates)) {
                $streak++;
                $checkDate->subDay();
            }
        }

        return response()->json([
            'completed' => $completed,
            'date' => $date,
            'streak' => $streak,
            'completion_rate' => $completion_rate,
        ]);
    }
}
