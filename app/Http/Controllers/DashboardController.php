<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function metrics(Request $request)
    {
        $user  = $request->user();
        $today = Carbon::today()->toDateString();

        // ── Basic Counts ─────────────────────────────────────
        $totalHabits  = $user->habits()->count();
        $habitsToday  = $user->habits()->whereHas('completions', function ($q) use ($today) {
            $q->where('completed_date', $today);
        })->count();

        $tasksTodo   = $user->tasks()->where('status', 'Todo')->count();
        $tasksInProg = $user->tasks()->where('status', 'In Progress')->count();
        $tasksDone   = $user->tasks()->where('status', 'Done')->count();
        $totalTasks  = $tasksTodo + $tasksInProg + $tasksDone;

        // ── Progress Percentage ──────────────────────────────
        $totalItems     = $totalHabits + $totalTasks;
        $completedItems = $habitsToday + $tasksDone;
        $progressPct    = $totalItems > 0 ? round(($completedItems / $totalItems) * 100) : 0;

        // ── Streak ───────────────────────────────────────────
        $completedDates = DB::table('habit_completions')
            ->join('habits', 'habit_completions.habit_id', '=', 'habits.id')
            ->where('habits.user_id', $user->id)
            ->select('completed_date')
            ->distinct()
            ->orderBy('completed_date', 'desc')
            ->pluck('completed_date')
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $streak    = 0;
        $checkDate = Carbon::today();

        if (in_array($today, $completedDates)) {
            $streak++;
            $checkDate->subDay();
            while (in_array($checkDate->toDateString(), $completedDates)) {
                $streak++;
                $checkDate->subDay();
            }
        } elseif (in_array(Carbon::yesterday()->toDateString(), $completedDates)) {
            $checkDate = Carbon::yesterday();
            $streak++;
            $checkDate->subDay();
            while (in_array($checkDate->toDateString(), $completedDates)) {
                $streak++;
                $checkDate->subDay();
            }
        }

        // ── Weekly Stats ─────────────────────────────────────
        $weeklyStats = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();

            $habitsDone = DB::table('habit_completions')
                ->join('habits', 'habit_completions.habit_id', '=', 'habits.id')
                ->where('habits.user_id', $user->id)
                ->where('completed_date', $date)
                ->count();

            $tasksDoneDay = DB::table('tasks')
                ->where('user_id', $user->id)
                ->where('status', 'Done')
                ->whereDate('updated_at', $date)
                ->count();

            $weeklyStats[] = [
                'date'   => Carbon::parse($date)->format('M d'),
                'habits' => $habitsDone,
                'tasks'  => $tasksDoneDay,
            ];
        }

        // ── Today's Habits (for dashboard list) ─────────────
        $todaysHabits = $user->habits()
            ->with(['completions' => fn($q) => $q->where('completed_date', $today)])
            ->get()
            ->map(function ($habit) {
                return [
                    'id'        => $habit->id,
                    'title'     => $habit->title,
                    'color'     => $habit->color,
                    'completed' => $habit->completions->isNotEmpty(),
                ];
            });

        // ── Pending Tasks (for dashboard list) ──────────────
        $pendingTasks = $user->tasks()
            ->whereIn('status', ['Todo', 'In Progress'])
            ->orderBy('deadline')
            ->limit(5)
            ->get()
            ->map(function ($task) {
                return [
                    'id'       => $task->id,
                    'title'    => $task->title,
                    'status'   => $task->status,
                    'deadline' => $task->deadline,
                    'priority' => $task->priority,
                ];
            });

        return response()->json([
            'total_habits'       => $totalHabits,
            'habits_today'       => $habitsToday,
            'tasks_todo'         => $tasksTodo + $tasksInProg,
            'tasks_done'         => $tasksDone,
            'progress_percentage'=> $progressPct,
            'streak'             => $streak,
            'weekly_stats'       => $weeklyStats,
            'todays_habits'      => $todaysHabits,
            'pending_tasks'      => $pendingTasks,
            'date'               => $today,
        ]);
    }
}
