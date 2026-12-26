<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ExerciseLog;
use App\Models\MonthlyPlan;
use App\Models\MuscleGroup;
use App\Models\PlannedExercise;
use App\Models\SetLog;
use App\Models\TrainingDay;
use App\Models\User;
use App\Models\WorkoutSession;
use App\Services\WorkoutProgressionAnalyzer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutProgressionMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_progression_matrix_computes_deltas_colors_order_change_and_pr_and_renders_view(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'client', 'coach_id' => $coach->id, 'is_active' => true]);

        $mg = MuscleGroup::create(['name' => 'Dorsal', 'slug' => 'dorsal']);
        $exJalon = Exercise::create(['name' => 'Jalón al pecho', 'muscle_group_id' => $mg->id, 'slug' => 'jalon-pecho']);
        $exRemo = Exercise::create(['name' => 'Remo MAG amplio', 'muscle_group_id' => $mg->id, 'slug' => 'remo-mag']);

        $plan = MonthlyPlan::create([
            'user_id' => $coach->id,
            'assigned_client_id' => $client->id,
            'month' => 10,
            'year' => 2026,
            'days_per_week' => 4,
            'split_type' => 'Meso 1',
        ]);

        $day = TrainingDay::create([
            'monthly_plan_id' => $plan->id,
            'day_number' => 1,
            'label' => 'Espalda',
        ]);

        $peJalon = PlannedExercise::create([
            'training_day_id' => $day->id,
            'exercise_id' => $exJalon->id,
            'client_id' => $client->id,
            'sets' => 3,
            'min_reps' => 8,
            'max_reps' => 12,
        ]);
        $peRemo = PlannedExercise::create([
            'training_day_id' => $day->id,
            'exercise_id' => $exRemo->id,
            'client_id' => $client->id,
            'sets' => 3,
            'min_reps' => 8,
            'max_reps' => 12,
        ]);

        // Sesión 1 (baseline): Jalón 1° (60x10 RPE 9 -> RIR 1), Remo 2° (50x10)
        $s1 = WorkoutSession::create(['user_id' => $client->id, 'training_day_id' => $day->id, 'start_time' => '2026-10-05 10:00:00']);
        $l1a = ExerciseLog::create(['workout_session_id' => $s1->id, 'planned_exercise_id' => $peJalon->id]);
        SetLog::create(['exercise_log_id' => $l1a->id, 'set_number' => 1, 'weight' => 60, 'reps' => 10, 'rpe' => 9]);
        $l1b = ExerciseLog::create(['workout_session_id' => $s1->id, 'planned_exercise_id' => $peRemo->id]);
        SetLog::create(['exercise_log_id' => $l1b->id, 'set_number' => 1, 'weight' => 50, 'reps' => 10, 'rpe' => 9]);

        // Sesión 2 (Subió claro + PR + Cambio de orden): Remo 1° (52.5x10), Jalón 2° (62.5x10)
        $s2 = WorkoutSession::create(['user_id' => $client->id, 'training_day_id' => $day->id, 'start_time' => '2026-10-12 10:00:00']);
        $l2b = ExerciseLog::create(['workout_session_id' => $s2->id, 'planned_exercise_id' => $peRemo->id]);
        SetLog::create(['exercise_log_id' => $l2b->id, 'set_number' => 1, 'weight' => 52.5, 'reps' => 10, 'rpe' => 9]);
        $l2a = ExerciseLog::create(['workout_session_id' => $s2->id, 'planned_exercise_id' => $peJalon->id]);
        SetLog::create(['exercise_log_id' => $l2a->id, 'set_number' => 1, 'weight' => 62.5, 'reps' => 10, 'rpe' => 9]);

        // Sesión 3 (Subió reps Jalón 62.5x11; Igual Remo 52.5x10)
        $s3 = WorkoutSession::create(['user_id' => $client->id, 'training_day_id' => $day->id, 'start_time' => '2026-10-19 10:00:00']);
        $l3b = ExerciseLog::create(['workout_session_id' => $s3->id, 'planned_exercise_id' => $peRemo->id]);
        SetLog::create(['exercise_log_id' => $l3b->id, 'set_number' => 1, 'weight' => 52.5, 'reps' => 10, 'rpe' => 9]);
        $l3a = ExerciseLog::create(['workout_session_id' => $s3->id, 'planned_exercise_id' => $peJalon->id]);
        SetLog::create(['exercise_log_id' => $l3a->id, 'set_number' => 1, 'weight' => 62.5, 'reps' => 11, 'rpe' => 9]);

        // Sesión 4 (Bajó Jalón 60x10)
        $s4 = WorkoutSession::create(['user_id' => $client->id, 'training_day_id' => $day->id, 'start_time' => '2026-10-26 10:00:00']);
        $l4b = ExerciseLog::create(['workout_session_id' => $s4->id, 'planned_exercise_id' => $peRemo->id]);
        SetLog::create(['exercise_log_id' => $l4b->id, 'set_number' => 1, 'weight' => 52.5, 'reps' => 10, 'rpe' => 9]);
        $l4a = ExerciseLog::create(['workout_session_id' => $s4->id, 'planned_exercise_id' => $peJalon->id]);
        SetLog::create(['exercise_log_id' => $l4a->id, 'set_number' => 1, 'weight' => 60, 'reps' => 10, 'rpe' => 9]);

        $matrix = app(WorkoutProgressionAnalyzer::class)->buildMatrix($client, $plan->id);

        $this->assertCount(4, $matrix['columns']);
        $this->assertCount(2, $matrix['rows']);

        $jalonRow = collect($matrix['rows'])->firstWhere('name', 'Jalón al pecho');
        $remoRow = collect($matrix['rows'])->firstWhere('name', 'Remo MAG amplio');

        // Columnas ordenadas de la más reciente (index 0 = S4) a la más antigua (index 3 = S1)
        $this->assertEquals('S4', $matrix['columns'][0]['code']);
        $this->assertEquals('S1', $matrix['columns'][3]['code']);

        // Jalón: index 0 = S4 (down), index 1 = S3 (up + PR), index 2 = S2 (strong_up + order_changed + PR), index 3 = S1 (baseline)
        $this->assertEquals('down', $jalonRow['cells'][0]['status']);
        $this->assertFalse($jalonRow['cells'][0]['is_pr']);

        $this->assertEquals('up', $jalonRow['cells'][1]['status']);
        $this->assertEquals('= +1r', $jalonRow['cells'][1]['sub_label']);
        $this->assertTrue($jalonRow['cells'][1]['is_pr']);

        $this->assertEquals('strong_up', $jalonRow['cells'][2]['status']);
        $this->assertEquals('+2.5 =r', $jalonRow['cells'][2]['sub_label']);
        $this->assertTrue($jalonRow['cells'][2]['order_changed']);
        $this->assertEquals(2, $jalonRow['cells'][2]['position']);
        $this->assertTrue($jalonRow['cells'][2]['is_pr']);

        $this->assertEquals('baseline', $jalonRow['cells'][3]['status']);
        $this->assertEquals('RIR 1', $jalonRow['cells'][3]['sub_label']);

        // Remo S3 (index 1): Igual
        $this->assertEquals('same', $remoRow['cells'][1]['status']);
        $this->assertEquals('= =r', $remoRow['cells'][1]['sub_label']);

        // Vista Web 200 OK
        $this->actingAs($coach)
            ->get(route('admin.users.workouts', $client))
            ->assertOk()
            ->assertSee('Análisis de Progresión por Ejercicio')
            ->assertSee('Jalón al pecho')
            ->assertSee('62.5×10')
            ->assertSee('Abrir todas las series')
            ->assertSee('Cambió de lugar');
    }

    public function test_defaults_to_latest_plan_only_and_supports_all_plans_option(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'client', 'coach_id' => $coach->id, 'is_active' => true]);

        $mg = MuscleGroup::create(['name' => 'Pierna', 'slug' => 'pierna']);
        $exOld = Exercise::create(['name' => 'Sentadilla Libre', 'muscle_group_id' => $mg->id, 'slug' => 'sentadilla']);
        $exNew = Exercise::create(['name' => 'Prensa Inclinada', 'muscle_group_id' => $mg->id, 'slug' => 'prensa']);

        $oldPlan = MonthlyPlan::create([
            'user_id' => $coach->id,
            'assigned_client_id' => $client->id,
            'month' => 9,
            'year' => 2026,
            'days_per_week' => 3,
            'split_type' => 'Plan Septiembre',
        ]);
        $oldDay = TrainingDay::create(['monthly_plan_id' => $oldPlan->id, 'day_number' => 1, 'label' => 'Pierna']);
        $peOld = PlannedExercise::create(['training_day_id' => $oldDay->id, 'exercise_id' => $exOld->id, 'client_id' => $client->id, 'sets' => 3, 'min_reps' => 8, 'max_reps' => 12]);
        $sOld = WorkoutSession::create(['user_id' => $client->id, 'training_day_id' => $oldDay->id, 'start_time' => '2026-09-10 10:00:00']);
        $lOld = ExerciseLog::create(['workout_session_id' => $sOld->id, 'planned_exercise_id' => $peOld->id]);
        SetLog::create(['exercise_log_id' => $lOld->id, 'set_number' => 1, 'weight' => 100, 'reps' => 8, 'rpe' => 8]);

        $newPlan = MonthlyPlan::create([
            'user_id' => $coach->id,
            'assigned_client_id' => $client->id,
            'month' => 10,
            'year' => 2026,
            'days_per_week' => 3,
            'split_type' => 'Plan Octubre',
        ]);
        $newDay = TrainingDay::create(['monthly_plan_id' => $newPlan->id, 'day_number' => 1, 'label' => 'Pierna']);
        $peNew = PlannedExercise::create(['training_day_id' => $newDay->id, 'exercise_id' => $exNew->id, 'client_id' => $client->id, 'sets' => 3, 'min_reps' => 8, 'max_reps' => 12]);
        $sNew = WorkoutSession::create(['user_id' => $client->id, 'training_day_id' => $newDay->id, 'start_time' => '2026-10-15 10:00:00']);
        $lNew = ExerciseLog::create(['workout_session_id' => $sNew->id, 'planned_exercise_id' => $peNew->id]);
        SetLog::create(['exercise_log_id' => $lNew->id, 'set_number' => 1, 'weight' => 180, 'reps' => 10, 'rpe' => 9]);

        // Por defecto: solo muestra el último plan (Plan Octubre)
        $defaultMatrix = app(WorkoutProgressionAnalyzer::class)->buildMatrix($client);
        $this->assertFalse($defaultMatrix['show_all_plans']);
        $this->assertEquals($newPlan->id, $defaultMatrix['selected_plan_id']);
        $this->assertCount(1, $defaultMatrix['columns']);
        $this->assertEquals('Prensa Inclinada', $defaultMatrix['rows'][0]['name']);

        // Al elegir "Ver todos los planes" (plan_id=all): muestra ambos ordenados del más reciente al más antiguo
        $allMatrix = app(WorkoutProgressionAnalyzer::class)->buildMatrix($client, null, null, null, true);
        $this->assertTrue($allMatrix['show_all_plans']);
        $this->assertCount(2, $allMatrix['columns']);
        $this->assertEquals($sNew->id, $allMatrix['columns'][0]['session_id']);
        $this->assertEquals($sOld->id, $allMatrix['columns'][1]['session_id']);
        $this->assertEquals('Prensa Inclinada', $allMatrix['rows'][0]['name']);
        $this->assertEquals('Sentadilla Libre', $allMatrix['rows'][1]['name']);

        // Verificar en vista web que aparece la opción "Ver todos los planes" y funciona ?plan_id=all
        $this->actingAs($coach)
            ->get(route('admin.users.workouts', $client))
            ->assertOk()
            ->assertSee('Ver todos los planes')
            ->assertSee('Prensa Inclinada')
            ->assertDontSee('Sentadilla Libre');

        $this->actingAs($coach)
            ->get(route('admin.users.workouts', ['user' => $client->id, 'plan_id' => 'all']))
            ->assertOk()
            ->assertSee('Prensa Inclinada')
            ->assertSee('Sentadilla Libre');
    }
}
