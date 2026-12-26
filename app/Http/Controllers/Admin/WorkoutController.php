<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Services\WorkoutProgressionAnalyzer;
use Illuminate\Http\Request;

class WorkoutController extends Controller
{
    public function __construct(
        protected WorkoutProgressionAnalyzer $progressionAnalyzer
    ) {}

    public function index(Request $request, User $user)
    {
        // Validation: coach can see their own workouts or their own clients
        if (auth()->user()->role === 'coach') {
            if ($user->id !== auth()->id() && $user->coach_id !== auth()->id()) {
                abort(403, 'No tienes permiso para ver los entrenamientos de este usuario.');
            }
        }

        $sessions = WorkoutSession::where('user_id', $user->id)
            ->with(['trainingDay.monthlyPlan'])
            ->orderBy('start_time', 'desc')
            ->get();

        $rawPlanId = $request->query('plan_id');
        $showAllPlans = ($rawPlanId === 'all');
        $planId = (!$showAllPlans && is_numeric($rawPlanId)) ? (int) $rawPlanId : null;
        $comparePlanId = (!$showAllPlans && $request->filled('compare_plan_id')) ? (int) $request->query('compare_plan_id') : null;
        $dayNumber = $request->filled('day_number') ? (int) $request->query('day_number') : null;

        $progression = $this->progressionAnalyzer->buildMatrix($user, $planId, $comparePlanId, $dayNumber, $showAllPlans);

        return view('admin.workouts.index', compact('user', 'sessions', 'progression'));
    }

    public function show(WorkoutSession $session)
    {
        $user = $session->user;

        // Validation: coach can see their own sessions or their own clients' sessions
        if (auth()->user()->role === 'coach') {
            if ($user->id !== auth()->id() && $user->coach_id !== auth()->id()) {
                abort(403, 'No tienes permiso para ver este entrenamiento.');
            }
        }

        $session->load(['trainingDay.monthlyPlan', 'exerciseLogs.plannedExercise.exercise', 'exerciseLogs.setLogs']);

        return view('admin.workouts.show', compact('session', 'user'));
    }
}
