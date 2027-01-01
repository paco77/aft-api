<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        if (in_array(auth()->user()->role, ['admin', 'super_admin', 'coach', 'gimnasio', 'independiente'])) {
            // Si el admin no está pidiendo vista previa explícita, redirigir a dashboard
            if (!request()->has('preview')) {
                return redirect()->route('admin.dashboard');
            }
        }
    }
    $settings = \App\Models\LandingSetting::getAllSettings();
    return view('welcome', compact('settings'));
})->name('landing.home');

// Política de Privacidad, Términos y Solicitud de Eliminación de Cuenta (públicas para web, Google Play y App Store)
Route::view('/privacidad', 'privacy')->name('privacy');
Route::view('/privacy', 'privacy');
Route::view('/terminos', 'terms')->name('terms');
Route::view('/terms', 'terms');
Route::get('/eliminar-cuenta', [\App\Http\Controllers\AccountDeletionController::class, 'show'])->name('account-deletion.show');
Route::post('/eliminar-cuenta', [\App\Http\Controllers\AccountDeletionController::class, 'store'])->name('account-deletion.store');
Route::get('/delete-account', [\App\Http\Controllers\AccountDeletionController::class, 'show']);
Route::post('/delete-account', [\App\Http\Controllers\AccountDeletionController::class, 'store']);

// Rutas de Autenticación
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class , 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class , 'login']);
Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class , 'logout'])->name('logout');

// Rutas de Registro (Coach, Independiente, Gimnasio)
Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class , 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class , 'register']);

// Rutas de Recuperación de Contraseña
Route::get('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class , 'showForm'])->name('password.request');
Route::post('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class , 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class , 'showForm'])->name('password.reset');
Route::post('/reset-password', [App\Http\Controllers\Auth\ResetPasswordController::class , 'reset'])->name('password.update');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminController::class , 'index'])->name('dashboard');

    // Rutas para Usuarios
    Route::patch('users/{user}/toggle-status', [\App\Http\Controllers\Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('users/{user}/send-questionnaire-alert', [\App\Http\Controllers\Admin\UserController::class, 'sendQuestionnaireAlert'])->name('users.send-questionnaire-alert');
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);

    // Rutas para Ejercicios
    Route::resource('exercises', \App\Http\Controllers\Admin\ExerciseController::class);
    Route::post('exercises/api-store', [\App\Http\Controllers\Admin\ExerciseController::class, 'apiStore'])->name('exercises.api-store');

    // Rutas para Planes
    Route::post('plans/{plan}/duplicate', [\App\Http\Controllers\Admin\PlanController::class, 'duplicate'])->name('plans.duplicate');
    Route::resource('plans', \App\Http\Controllers\Admin\PlanController::class);
    Route::get('plans/{plan}/pdf', [\App\Http\Controllers\Admin\PlanController::class, 'exportPdf'])->name('plans.pdf');

    // Rutas para Catálogo de Alimentos (Exclusivo Administrador), Grupos/Equivalentes SMAE y Planes de Alimentación
    Route::get('foods/search', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'searchFoods'])->name('foods.search');
    Route::get('foods/sync-catalog', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'syncCatalog'])->name('foods.sync');
    Route::post('foods/import-excel', [\App\Http\Controllers\Admin\FoodController::class, 'importExcel'])->name('foods.import-excel');
    Route::patch('foods/{food}/toggle-active', [\App\Http\Controllers\Admin\FoodController::class, 'toggleActive'])->name('foods.toggle-active');
    Route::resource('foods', \App\Http\Controllers\Admin\FoodController::class)->except(['show']);

    Route::get('exchange-groups', [\App\Http\Controllers\Admin\FoodExchangeGroupController::class, 'index'])->name('exchange-groups.index');
    Route::put('exchange-groups/{exchangeGroup}', [\App\Http\Controllers\Admin\FoodExchangeGroupController::class, 'update'])->name('exchange-groups.update');
    Route::post('exchange-groups/{exchangeGroup}/subgroups', [\App\Http\Controllers\Admin\FoodExchangeGroupController::class, 'storeSubgroup'])->name('exchange-groups.subgroups.store');
    Route::delete('exchange-subgroups/{subgroup}', [\App\Http\Controllers\Admin\FoodExchangeGroupController::class, 'destroySubgroup'])->name('exchange-subgroups.destroy');
    Route::get('exchanges', [\App\Http\Controllers\Admin\FoodExchangeGroupController::class, 'exchangesIndex'])->name('exchanges.index');
    Route::post('exchanges/{food}/definition', [\App\Http\Controllers\Admin\FoodExchangeGroupController::class, 'updateDefinition'])->name('exchanges.update-definition');
    Route::post('nutrition-plans/smae/auto-distribute', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'autoDistributeExchanges'])->name('nutrition-plans.smae.auto-distribute');
    Route::post('nutrition-plans/smae/calculate', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'calculateSmaePreview'])->name('nutrition-plans.smae.calculate');
    Route::post('nutrition-plans/generate-option-2', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'generateOption2'])->name('nutrition-plans.generate-option-2');
    Route::post('nutrition-plans/{nutrition_plan}/duplicate', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'duplicate'])->name('nutrition-plans.duplicate');
    Route::get('nutrition-plans/{nutrition_plan}/substitutions', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'substitutions'])->name('nutrition-plans.substitutions');
    Route::post('nutrition-plans/{nutrition_plan}/substitutions/groups', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'storeSubstitutionGroup'])->name('nutrition-plans.substitutions.groups.store');
    Route::delete('nutrition-plans/{nutrition_plan}/substitutions/groups/{group}', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'destroySubstitutionGroup'])->name('nutrition-plans.substitutions.groups.destroy');
    Route::post('nutrition-plans/{nutrition_plan}/substitutions/groups/{group}/options', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'storeSubstitutionOption'])->name('nutrition-plans.substitutions.options.store');
    Route::delete('nutrition-plans/{nutrition_plan}/substitutions/options/{option}', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'destroySubstitutionOption'])->name('nutrition-plans.substitutions.options.destroy');
    Route::post('nutrition-plans/{nutrition_plan}/publish', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'publish'])->name('nutrition-plans.publish');
    Route::get('nutrition-plans/{nutrition_plan}/versions', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'versions'])->name('nutrition-plans.versions');
    Route::get('nutrition-plans/{nutrition_plan}/patient-preview', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'patientPreview'])->name('nutrition-plans.patient-preview');
    Route::get('nutrition-plans/{nutrition_plan}/meal-foods/{mealFood}/swap-suggestions', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'swapSuggestions'])->name('nutrition-plans.meal-foods.swap-suggestions');
    Route::post('nutrition-plans/{nutrition_plan}/meal-foods/{mealFood}/swap', [\App\Http\Controllers\Admin\NutritionPlanSmaeController::class, 'applyFoodSwap'])->name('nutrition-plans.meal-foods.swap');
    Route::resource('nutrition-plans', \App\Http\Controllers\Admin\NutritionPlanController::class);
    Route::get('nutrition-plans/{nutrition_plan}/pdf', [\App\Http\Controllers\Admin\NutritionPlanController::class, 'exportPdf'])->name('nutrition-plans.pdf');

    // FatSecret Web Route for Admin Panel
    Route::get('/fatsecret/search', [\App\Http\Controllers\Api\FatSecretController::class, 'search'])->name('fatsecret.search');

    // Rutas para Actividades al Aire Libre (Cardio GPS)
    Route::resource('outdoor-activities', \App\Http\Controllers\Admin\OutdoorActivityController::class)->only(['index', 'destroy']);

    // Rutas para Cuestionarios Base y de Revisión (Coach / Admin)
    Route::post('questionnaires/import-pdf', [\App\Http\Controllers\Admin\QuestionnaireController::class, 'importPdf'])->name('questionnaires.import-pdf');
    Route::patch('questionnaires/{questionnaire}/toggle-active', [\App\Http\Controllers\Admin\QuestionnaireController::class, 'toggleActive'])->name('questionnaires.toggle-active');
    Route::post('questionnaires/{questionnaire}/responses', [\App\Http\Controllers\Admin\QuestionnaireController::class, 'storeResponse'])->name('questionnaires.responses.store');
    Route::patch('questionnaires/{questionnaire}/responses/{response}/toggle-close', [\App\Http\Controllers\Admin\QuestionnaireController::class, 'toggleResponseClose'])->name('questionnaires.responses.toggle-close');
    Route::patch('questionnaires/responses/{response}/mark-viewed', [\App\Http\Controllers\Admin\QuestionnaireController::class, 'markResponseViewed'])->name('questionnaires.responses.mark-viewed');
    Route::resource('questionnaires', \App\Http\Controllers\Admin\QuestionnaireController::class);

    // Rutas para Entrenamientos y Progreso
    Route::get('/users/{user}/workouts', [\App\Http\Controllers\Admin\WorkoutController::class, 'index'])->name('users.workouts');
    Route::get('/users/{user}/progress', [\App\Http\Controllers\Admin\UserController::class, 'progress'])->name('users.progress');
    Route::post('/users/{user}/progress', [\App\Http\Controllers\Admin\UserController::class, 'storeProgress'])->name('users.progress.store');
    Route::get('/users/{user}/progress/{progress}/edit', [\App\Http\Controllers\Admin\UserController::class, 'editProgress'])->name('users.progress.edit');
    Route::put('/users/{user}/progress/{progress}', [\App\Http\Controllers\Admin\UserController::class, 'updateProgress'])->name('users.progress.update');
    Route::patch('/users/{user}/progress/{progress}/toggle-review-alert', [\App\Http\Controllers\Admin\UserController::class, 'toggleReviewAlert'])->name('users.progress.toggle-review-alert');
    Route::delete('/users/{user}/progress/{progress}', [\App\Http\Controllers\Admin\UserController::class, 'destroyProgress'])->name('users.progress.destroy');
    Route::get('/users/{user}/nutrition-plans', [\App\Http\Controllers\Admin\UserController::class, 'nutritionPlans'])->name('users.nutrition-plans');
    Route::get('/users/{user}/plans', [\App\Http\Controllers\Admin\UserController::class, 'plans'])->name('users.plans');
    Route::get('/workouts/{session}', [\App\Http\Controllers\Admin\WorkoutController::class, 'show'])->name('workouts.show');

    // Rutas para Rutinas de Gimnasio (No ligadas a planes mensuales)
    Route::get('gym-routines/qr', [\App\Http\Controllers\Admin\GymRoutineController::class, 'qr'])->name('gym-routines.qr');
    Route::resource('gym-routines', \App\Http\Controllers\Admin\GymRoutineController::class);

    // Perfil de Coach / Gimnasio
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class , 'edit'])->name('profile.edit');
    Route::post('/profile', [\App\Http\Controllers\ProfileController::class , 'update'])->name('profile.update');

    // Gestión del Landing Page (Exclusivo Super Administrador)
    Route::get('/landing', [\App\Http\Controllers\Admin\LandingPageController::class, 'edit'])->name('landing.edit');
    Route::put('/landing', [\App\Http\Controllers\Admin\LandingPageController::class, 'update'])->name('landing.update');
    Route::post('/landing/reset', [\App\Http\Controllers\Admin\LandingPageController::class, 'resetDefaults'])->name('landing.reset');
});

// Rutas Públicas de Gimnasio (Acceso mediante escaneo de Código QR)
Route::get('/gimnasio/{identifier}', [\App\Http\Controllers\GymPublicController::class, 'showRoutines'])->name('gym.routines');
Route::get('/gimnasio/{identifier}/rutina/{trainingDay}/entrenar', [\App\Http\Controllers\GymPublicController::class, 'liveWorkout'])->name('gym.workout');
Route::post('/gimnasio/workout/save', [\App\Http\Controllers\GymPublicController::class, 'saveWorkout'])->name('gym.workout.save');

// Rutas Web Públicas Firmadas para Cuestionarios de Clientes (firma relativa para funcionar en localhost, IP local o dominio)
Route::get('/cuestionario/{questionnaire}/cliente/{client}', [\App\Http\Controllers\PublicQuestionnaireController::class, 'show'])
    ->middleware('signed:relative')
    ->name('questionnaires.public.show');
Route::post('/cuestionario/{questionnaire}/cliente/{client}', [\App\Http\Controllers\PublicQuestionnaireController::class, 'submit'])
    ->middleware('signed:relative')
    ->name('questionnaires.public.submit');

