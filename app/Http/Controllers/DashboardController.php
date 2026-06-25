<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function metrics(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        // Basic Counts
        $totalHabits = $user->habits()->count();
        $habitsToday = $user->habits()->whereHas('completions', function($query) use ($today) {
            $query->where('completed_date', $today);
        })->count();

        $tasksTodo = $user->tasks()->where('status', 'Todo')->count();
        $tasksDone = $user->tasks()->where('status', 'Done')->count();
        $totalTasks = $tasksTodo + $tasksDone;

        // Progress Percentage
        $totalItems = $totalHabits + $totalTasks;
        $completedItems = $habitsToday + $tasksDone;
        $progressPercentage = $totalItems > 0 ? round(($completedItems / $totalItems) * 100) : 0;

        // Calculate Streak
        // Find all unique dates where user completed at least 1 habit
        $completedDates = DB::table('habit_completions')
            ->join('habits', 'habit_completions.habit_id', '=', 'habits.id')
            ->where('habits.user_id', $user->id)
            ->select('completed_date')
            ->distinct()
            ->orderBy('completed_date', 'desc')
            ->pluck('completed_date')
            ->toArray();

        $streak = 0;
        $checkDate = Carbon::today();
        
        // If today is not in completed dates, but yesterday is, the streak is still alive, 
        // we just haven't completed today's yet.
        // Let's iterate backwards.
        $dateStrings = array_map(function($d) { return Carbon::parse($d)->toDateString(); }, $completedDates);
        
        if (in_array($today, $dateStrings)) {
            // Completed today
            $streak++;
            $checkDate->subDay();
            while (in_array($checkDate->toDateString(), $dateStrings)) {
                $streak++;
                $checkDate->subDay();
            }
        } else if (in_array($checkDate->subDay()->toDateString(), $dateStrings)) {
            // Didn't complete today, but completed yesterday (streak alive but not updated for today)
            $streak++;
            $checkDate->subDay();
            while (in_array($checkDate->toDateString(), $dateStrings)) {
                $streak++;
                $checkDate->subDay();
            }
        }

        // Weekly Stats
        $weeklyStats = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            
            $habitsDoneThatDay = DB::table('habit_completions')
                ->join('habits', 'habit_completions.habit_id', '=', 'habits.id')
                ->where('habits.user_id', $user->id)
                ->where('completed_date', $date)
                ->count();
                
            $tasksDoneThatDay = DB::table('tasks')
                ->where('user_id', $user->id)
                ->where('status', 'Done')
                // Assuming we want tasks created or updated that day. 
                // A true historical tasks-done would require a completion date field on tasks. 
                // Let's use updated_at for tasks completed that day.
                ->whereDate('updated_at', $date)
                ->count();

            $weeklyStats[] = [
                'date' => Carbon::parse($date)->format('M d'),
                'habits' => $habitsDoneThatDay,
                'tasks' => $tasksDoneThatDay
            ];
        }

        return response()->json([
            'total_habits' => $totalHabits,
            'habits_today' => $habitsToday,
            'tasks_todo' => $tasksTodo,
            'tasks_done' => $tasksDone,
            'progress_percentage' => $progressPercentage,
            'streak' => $streak,
            'weekly_stats' => $weeklyStats,
            'date' => $today
        ]);
    }
}
