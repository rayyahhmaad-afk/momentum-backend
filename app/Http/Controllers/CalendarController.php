<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;

class CalendarController extends Controller
{
    public function events(Request $request)
    {
        $user = $request->user();
        
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        if (!$startDate || !$endDate) {
            $year = $request->query('year', Carbon::now()->year);
            $month = $request->query('month', Carbon::now()->month);
            $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        }

        // Fetch Tasks with deadline in this month
        $tasks = $user->tasks()
            ->whereBetween('deadline', [$startDate, $endDate])
            ->get();

        // Fetch Habit Completions in this month
        $habitCompletions = $user->habits()
            ->with(['completions' => function($query) use ($startDate, $endDate) {
                $query->whereBetween('completed_date', [$startDate, $endDate]);
            }])
            ->get();

        // Group by date
        $eventsByDate = [];

        foreach ($tasks as $task) {
            $date = Carbon::parse($task->deadline)->toDateString();
            if (!isset($eventsByDate[$date])) {
                $eventsByDate[$date] = ['tasks' => [], 'habits' => []];
            }
            $eventsByDate[$date]['tasks'][] = [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status
            ];
        }

        foreach ($habitCompletions as $habit) {
            foreach ($habit->completions as $completion) {
                $date = $completion->completed_date;
                if (!isset($eventsByDate[$date])) {
                    $eventsByDate[$date] = ['tasks' => [], 'habits' => []];
                }
                $eventsByDate[$date]['habits'][] = [
                    'id' => $habit->id,
                    'title' => $habit->title,
                    'color' => $habit->color
                ];
            }
        }

        return response()->json($eventsByDate);
    }
}
