<?php

namespace Tests\Feature;

use App\Models\ClientProgressLog;
use App\Models\Exercise;
use App\Models\ExerciseLog;
use App\Models\MonthlyPlan;
use App\Models\MuscleGroup;
use App\Models\PlannedExercise;
use App\Models\SetLog;
use App\Models\TrainingDay;
use App\Models\User;
use App\Models\WorkoutSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlanUpdateAndProgressTest extends TestCase
{
    use RefreshDatabase;

    protected User $coach;
    protected User $client;
    protected Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coach = User::factory()->create([
            'name' => 'Coach Test',
            'role' => 'coach',
            'is_active' => true,
        ]);

        $this->client = User::factory()->create([
            'name' => 'Ajax',
            'role' => 'client',
            'coach_id' => $this->coach->id,
            'is_active' => true,
        ]);

        $mg = MuscleGroup::create(['name' => 'Espalda', 'slug' => 'espalda']);

        $this->exercise = Exercise::create([
            'name' => 'Pullover con cuerdas o barra',
            'slug' => 'pullover-cuerdas-barra',
            'muscle_group_id' => $mg->id,
            'video_url' => '/storage/exercises/videos/pullover.gif',
            'is_custom' => false,
            'is_active' => true,
        ]);
    }

    public function test_updating_plan_via_api_does_not_duplicate_plan_and_preserves_workout_sessions(): void
    {
        Sanctum::actingAs($this->coach);

        $plan = MonthlyPlan::create([
            'user_id' => $this->coach->id,
            'assigned_client_id' => $this->client->id,
            'month' => 'Septiembre',
            'year' => 2026,
            'days_per_week' => 2,
            'split_type' => 'Torso/Pierna',
        ]);

        $day1 = TrainingDay::create([
            'monthly_plan_id' => $plan->id,
            'day_number' => 1,
            'label' => 'Día 1',
            'muscle_groups' => ['Espalda'],
        ]);

        $day2 = TrainingDay::create([
            'monthly_plan_id' => $plan->id,
            'day_number' => 2,
            'label' => 'Día 2',
            'muscle_groups' => ['Espalda'],
        ]);

        $pe1 = PlannedExercise::create([
            'training_day_id' => $day1->id,
            'exercise_id' => $this->exercise->id,
            'sets' => 3,
            'min_reps' => 8,
            'max_reps' => 12,
        ]);

        $pe2 = PlannedExercise::create([
            'training_day_id' => $day2->id,
            'exercise_id' => $this->exercise->id,
            'sets' => 3,
            'min_reps' => 10,
            'max_reps' => 12,
        ]);

        // Registrar sesiones realizadas en ambos días
        $session1 = WorkoutSession::create([
            'user_id' => $this->client->id,
            'training_day_id' => $day1->id,
            'start_time' => now()->subDays(2),
            'end_time' => now()->subDays(2)->addHour(),
        ]);
        $exLog1 = ExerciseLog::create([
            'workout_session_id' => $session1->id,
            'planned_exercise_id' => $pe1->id,
        ]);
        SetLog::create([
            'exercise_log_id' => $exLog1->id,
            'set_number' => 1,
            'weight' => 45,
            'reps' => 10,
        ]);

        $session2 = WorkoutSession::create([
            'user_id' => $this->client->id,
            'training_day_id' => $day2->id,
            'start_time' => now()->subDay(),
            'end_time' => now()->subDay()->addHour(),
        ]);
        $exLog2 = ExerciseLog::create([
            'workout_session_id' => $session2->id,
            'planned_exercise_id' => $pe2->id,
        ]);
        SetLog::create([
            'exercise_log_id' => $exLog2->id,
            'set_number' => 1,
            'weight' => 50,
            'reps' => 12,
        ]);

        // Modificar el plan de Septiembre (se edita Día 1 con RIR + video externo y se quita Día 2)
        $response = $this->putJson("/api/plans/{$plan->id}", [
            'assigned_client_id' => $this->client->id,
            'month' => 'Septiembre',
            'year' => 2026,
            'days_per_week' => 1,
            'split_type' => 'Full Body',
            'comment' => 'Actualizado sin duplicar',
            'days' => [
                [
                    'id' => $day1->id,
                    'day_number' => 1,
                    'label' => 'Día 1 Actualizado',
                    'muscle_groups' => ['Espalda'],
                    'exercises' => [
                        [
                            'id' => $pe1->id,
                            'exercise_id' => $this->exercise->id,
                            'sets' => 4,
                            'min_reps' => 8,
                            'max_reps' => 10,
                            'rir' => '2',
                            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk();

        // 1. No debe haberse duplicado el plan
        $this->assertSame(1, MonthlyPlan::count());
        $plan->refresh();
        $this->assertSame('Full Body', $plan->split_type);
        $this->assertSame('Actualizado sin duplicar', $plan->comment);

        // 2. El ejercicio conserva su GIF en catálogo y guarda el link externo en el plan
        $pe1->refresh();
        $this->assertSame('2', $pe1->rir);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $pe1->video_url);
        $this->assertSame('/storage/exercises/videos/pullover.gif', $this->exercise->fresh()->video_url);

        // 3. Ninguna sesión realizada se borró
        $this->assertSame(2, WorkoutSession::count());
        $this->assertSame(2, ExerciseLog::count());
        $this->assertSame(2, SetLog::count());

        // 4. Día 2 quedó archivado (no borrado) y sus logs siguen visibles en GET /api/plans
        $day2->refresh();
        $this->assertNotNull($day2->archived_at);
        $this->assertCount(1, $plan->trainingDays);

        $listResponse = $this->getJson('/api/plans');
        $listResponse->assertOk();
        $logs = $listResponse->json('data.0.logs') ?? $listResponse->json('0.logs');
        $this->assertCount(2, $logs);
    }

    public function test_updating_plan_via_web_does_not_duplicate_plan_and_preserves_workout_sessions(): void
    {
        $this->actingAs($this->coach);

        $plan = MonthlyPlan::create([
            'user_id' => $this->coach->id,
            'assigned_client_id' => $this->client->id,
            'month' => 'Septiembre',
            'year' => 2026,
            'days_per_week' => 1,
            'split_type' => 'Torso/Pierna',
        ]);

        $day1 = TrainingDay::create([
            'monthly_plan_id' => $plan->id,
            'day_number' => 1,
            'label' => 'Día 1',
            'muscle_groups' => ['Espalda'],
        ]);

        $pe1 = PlannedExercise::create([
            'training_day_id' => $day1->id,
            'exercise_id' => $this->exercise->id,
            'sets' => 3,
            'min_reps' => 8,
            'max_reps' => 12,
        ]);

        $session = WorkoutSession::create([
            'user_id' => $this->client->id,
            'training_day_id' => $day1->id,
            'start_time' => now()->subDay(),
            'end_time' => now()->subDay()->addHour(),
        ]);
        $exLog = ExerciseLog::create([
            'workout_session_id' => $session->id,
            'planned_exercise_id' => $pe1->id,
        ]);
        SetLog::create([
            'exercise_log_id' => $exLog->id,
            'set_number' => 1,
            'weight' => 40,
            'reps' => 10,
        ]);

        $response = $this->put("/admin/plans/{$plan->id}", [
            'assigned_client_id' => $this->client->id,
            'month' => 'Septiembre',
            'year' => 2026,
            'days_per_week' => 1,
            'split_type' => 'Upper/Lower',
            'days' => [
                [
                    'day_number' => 1,
                    'label' => 'Día 1 Web Editado',
                    'muscle_groups' => ['Espalda'],
                    'exercises' => [
                        [
                            'exercise_id' => $this->exercise->id,
                            'sets' => 5,
                            'min_reps' => 6,
                            'max_reps' => 8,
                            'rir' => '1',
                            'video_url' => '',
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertSame(1, MonthlyPlan::count());
        $this->assertSame(1, WorkoutSession::count());
        $this->assertSame(1, ExerciseLog::count());
        $this->assertSame(1, SetLog::count());
        $this->assertNull($pe1->fresh()->video_url);
        $this->assertSame(5, $pe1->fresh()->sets);
    }

    public function test_updating_and_deleting_client_progress_via_api(): void
    {
        Sanctum::actingAs($this->coach);

        $progress = ClientProgressLog::create([
            'client_id' => $this->client->id,
            'coach_id' => $this->coach->id,
            'weight' => 75.5,
            'comments' => 'Inicial',
            'recorded_at' => now()->toDateString(),
        ]);

        // 1. POST directo (como envía la app móvil ahora)
        $resPost = $this->postJson("/api/clients/{$this->client->id}/progress/{$progress->id}", [
            'weight' => 74.2,
            'comments' => 'Actualizado con POST',
            'recorded_at' => now()->toDateString(),
        ]);
        $resPost->assertOk();
        $this->assertEquals(74.2, (float) $progress->fresh()->weight);

        // 2. POST con _method=PUT (retrocompatibilidad sin 405)
        $resPut = $this->postJson("/api/clients/{$this->client->id}/progress/{$progress->id}", [
            '_method' => 'PUT',
            'weight' => 73.8,
            'comments' => 'Actualizado con _method=PUT',
            'recorded_at' => now()->toDateString(),
        ]);
        $resPut->assertOk();
        $this->assertEquals(73.8, (float) $progress->fresh()->weight);

        // 3. Eliminar evaluación
        $resDelete = $this->deleteJson("/api/clients/{$this->client->id}/progress/{$progress->id}");
        $resDelete->assertOk();
        $this->assertDatabaseMissing('client_progress_logs', ['id' => $progress->id]);
    }

    public function test_bulk_workout_session_saves_and_persists_in_history(): void
    {
        Sanctum::actingAs($this->client);

        $plan = MonthlyPlan::create([
            'user_id' => $this->coach->id,
            'assigned_client_id' => $this->client->id,
            'month' => 'Diciembre',
            'year' => 2026,
            'days_per_week' => 1,
            'split_type' => 'Full Body',
        ]);

        $day = TrainingDay::create([
            'monthly_plan_id' => $plan->id,
            'day_number' => 1,
            'label' => 'Día 1',
            'muscle_groups' => ['Espalda'],
        ]);

        $pe = PlannedExercise::create([
            'training_day_id' => $day->id,
            'exercise_id' => $this->exercise->id,
            'sets' => 3,
            'min_reps' => 8,
            'max_reps' => 12,
        ]);

        $res = $this->postJson('/api/workouts/bulk', [
            'training_day_id' => $day->id,
            'start_time' => now()->subMinutes(45)->toIso8601String(),
            'end_time' => now()->toIso8601String(),
            'duration' => 45,
            'comments' => 'Buena sesión',
            'exercises' => [
                [
                    'planned_exercise_id' => $pe->id,
                    'set_logs' => [
                        ['set_number' => 1, 'weight' => 40, 'weight_lb' => 88.2, 'reps' => 10],
                        ['set_number' => 2, 'weight' => 45, 'weight_lb' => 99.2, 'reps' => 8],
                    ],
                ],
            ],
        ]);

        $res->assertCreated();
        $this->assertSame(1, WorkoutSession::count());
        $this->assertSame(1, ExerciseLog::count());
        $this->assertSame(2, SetLog::count());

        // 40*10 + 45*8 = 400 + 360 = 760 kg
        $this->assertEquals(760.0, (float) ExerciseLog::first()->tonnage);

        $historyRes = $this->getJson('/api/workouts/history');
        $historyRes->assertOk();
        $historyData = $historyRes->json('data') ?? $historyRes->json();
        $this->assertCount(1, $historyData);
        $this->assertEquals(760.0, (float) ($historyData[0]['exercise_logs'][0]['tonnage'] ?? 0));
    }
}
