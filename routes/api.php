<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ExerciseController;
use App\Http\Controllers\Api\MuscleGroupController;
use App\Http\Controllers\Api\OutdoorActivityController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\WorkoutController;
use App\Http\Controllers\Api\NutritionPlanController;

// Auth Routes
Route::post('/register', [AuthController::class , 'register']);
Route::post('/login', [AuthController::class , 'login']);
Route::get('/ping', function () {
    return response()->json(['status' => 'ok']);
});

// Password Reset Routes
Route::post('/forgot-password', [PasswordResetController::class , 'forgotPassword']);
Route::post('/verify-reset-code', [PasswordResetController::class , 'verifyCode']);
Route::post('/reset-password', [PasswordResetController::class , 'resetPassword']);
Route::post('/force-reset-password', [PasswordResetController::class , 'forceReset']);

// Protected Routes
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class , 'logout']);
    Route::get('/me', [AuthController::class , 'me']);
    Route::put('/profile', [AuthController::class , 'updateProfile']);

    Route::apiResource('clients', ClientController::class);
    Route::get('/clients/{client}/progress', [\App\Http\Controllers\Api\ClientProgressController::class, 'index']);
    Route::post('/clients/{client}/progress', [\App\Http\Controllers\Api\ClientProgressController::class, 'store']);
    Route::match(['post', 'put', 'patch'], '/clients/{client}/progress/{progress}', [\App\Http\Controllers\Api\ClientProgressController::class, 'update']); // Acepta POST directo o POST con _method=PUT para subida de archivos
    Route::delete('/clients/{client}/progress/{progress}', [\App\Http\Controllers\Api\ClientProgressController::class, 'destroy']);

    // Exercises & Muscle Groups
    Route::apiResource('exercises', ExerciseController::class);
    Route::apiResource('muscle-groups', MuscleGroupController::class)->only(['index', 'show']);

    // Plans
    Route::get('/plans/active', [PlanController::class , 'activePlan']);
    Route::post('/plans/{plan}/duplicate', [PlanController::class , 'duplicate']);
    Route::match(['put', 'patch'], '/planned-exercises/{plannedExercise}', [PlanController::class, 'updatePlannedExercise']);
    Route::apiResource('plans', PlanController::class);

    // Workouts
    Route::get('/workouts/history', [WorkoutController::class , 'history']);
    Route::post('/workouts/bulk', [WorkoutController::class , 'bulkLog']);
    Route::post('/workouts/start', [WorkoutController::class , 'startSession']);
    Route::post('/workouts/{session}/log-exercise', [WorkoutController::class , 'logExercise']);
    Route::post('/exercise-logs/{log}/log-set', [WorkoutController::class , 'logSet']);
    Route::post('/workouts/{session}/finish', [WorkoutController::class , 'finishSession']);

    // USDA FoodData Central
    Route::get('/usda/search', [\App\Http\Controllers\Api\UsdaController::class , 'search']);

    // FatSecret
    Route::get('/fatsecret/search', [\App\Http\Controllers\Api\FatSecretController::class , 'search']);

    // Foods Catalog (DB table foods)
    Route::get('/foods', [NutritionPlanController::class , 'searchFoods']);
    Route::get('/foods/search', [NutritionPlanController::class , 'searchFoods']);

    // Nutrition Plans
    Route::get('/nutrition-plans/active', [NutritionPlanController::class, 'activePlan']);
    Route::post('/nutrition-plans/compare-options', [NutritionPlanController::class, 'compareOptionsPreview']);
    Route::get('/nutrition-plans/{nutrition_plan}/meal-foods/{mealFood}/swap-suggestions', [NutritionPlanController::class, 'swapSuggestions']);
    Route::post('/nutrition-plans/{nutrition_plan}/meal-foods/{mealFood}/swap', [NutritionPlanController::class, 'applyFoodSwap']);
    Route::apiResource('nutrition-plans', NutritionPlanController::class);

    // Steps
    Route::get('/steps', [\App\Http\Controllers\Api\StepLogController::class, 'index']);
    Route::post('/steps', [\App\Http\Controllers\Api\StepLogController::class, 'store']);

    // Outdoor Activities (Cardio GPS)
    Route::get('/outdoor-activities', [OutdoorActivityController::class, 'index']);
    Route::post('/outdoor-activities', [OutdoorActivityController::class, 'store']);
    Route::delete('/outdoor-activities/{outdoorActivity}', [OutdoorActivityController::class, 'destroy']);

    // Cuestionarios Base (Nuevos Clientes) y de Revisión
    Route::get('/questionnaires/pending-alerts', [\App\Http\Controllers\Api\QuestionnaireController::class, 'pendingAlerts']);
    Route::get('/questionnaires/coach-pending-reviews', [\App\Http\Controllers\Api\QuestionnaireController::class, 'coachPendingReviews']);
    Route::match(['post', 'patch'], '/questionnaire-responses/{response}/mark-reviewed', [\App\Http\Controllers\Api\QuestionnaireController::class, 'markResponseReviewed']);
    Route::post('/clients/{client}/send-questionnaire-alert', [\App\Http\Controllers\Api\QuestionnaireController::class, 'sendAlert']);
    Route::post('/questionnaires/import-pdf', [\App\Http\Controllers\Api\QuestionnaireController::class, 'importPdf']);
    Route::get('/questionnaires/{questionnaire}/responses', [\App\Http\Controllers\Api\QuestionnaireController::class, 'responses']);
    Route::post('/questionnaires/{questionnaire}/responses', [\App\Http\Controllers\Api\QuestionnaireController::class, 'submitResponse']);
    Route::apiResource('questionnaires', \App\Http\Controllers\Api\QuestionnaireController::class);
});
