<?php

namespace Tests\Feature;

use App\Models\ClientProgressLog;
use App\Models\CoachQuestionnaire;
use App\Models\NutritionPlan;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Services\QuestionnaireEvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuestionnairePeriodTrendsTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_uniqueness_editing_locking_history_nutrition_plan_and_trends(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'client', 'coach_id' => $coach->id, 'is_active' => true]);

        $planNov = NutritionPlan::create([
            'coach_id' => $coach->id,
            'client_id' => $client->id,
            'name' => 'Plan Noviembre Definición',
            'objective' => 'perdida_grasa',
            'weight' => 80,
            'height' => 178,
            'age' => 30,
            'gender' => 'male',
            'activity_level' => 'moderado',
            'tdee' => 2500,
            'target_calories' => 2100,
            'total_calories' => 2100,
            'total_protein' => 170,
            'total_carbs' => 200,
            'total_fat' => 65,
            'is_active' => true,
            'created_at' => '2026-11-01 09:00:00',
        ]);

        ClientProgressLog::create([
            'client_id' => $client->id,
            'coach_id' => $coach->id,
            'weight' => 80.5,
            'body_fat_percentage' => 18.2,
            'recorded_at' => '2026-11-28',
        ]);

        ClientProgressLog::create([
            'client_id' => $client->id,
            'coach_id' => $coach->id,
            'weight' => 79.0,
            'body_fat_percentage' => 17.1,
            'recorded_at' => '2026-12-27',
        ]);

        $questionnaire = CoachQuestionnaire::create([
            'coach_id' => $coach->id,
            'title' => 'Revisión Mensual Nutricional',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => true,
        ]);

        $qAdh = QuestionnaireQuestion::create(['coach_questionnaire_id' => $questionnaire->id, 'question_text' => '¿Cómo fue tu adherencia al plan?', 'question_type' => 'open', 'sort_order' => 0]);
        $qHun = QuestionnaireQuestion::create(['coach_questionnaire_id' => $questionnaire->id, 'question_text' => '¿Nivel de hambre / saciedad (1-10)?', 'question_type' => 'open', 'sort_order' => 1]);
        $qDig = QuestionnaireQuestion::create(['coach_questionnaire_id' => $questionnaire->id, 'question_text' => '¿Cómo estuvo tu digestión?', 'question_type' => 'open', 'sort_order' => 2]);
        $qHyd = QuestionnaireQuestion::create(['coach_questionnaire_id' => $questionnaire->id, 'question_text' => '¿Cuánta hidratación / agua consumiste al día?', 'question_type' => 'open', 'sort_order' => 3]);
        $qEne = QuestionnaireQuestion::create(['coach_questionnaire_id' => $questionnaire->id, 'question_text' => '¿Cuál fue tu nivel de energía (1-10)?', 'question_type' => 'open', 'sort_order' => 4]);

        // 1. Cliente responde Noviembre 2026 desde enlace público firmado
        $novSubmitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
            'period' => '2026-11',
        ], absolute: false);

        $this->post($novSubmitUrl, [
            'period_key' => '2026-11',
            'answers' => [
                $qAdh->id => '70%',
                $qHun->id => '6',
                $qDig->id => 'Regular',
                $qHyd->id => '2 litros',
                $qEne->id => '6',
            ],
        ])->assertOk();

        $this->assertDatabaseCount('questionnaire_responses', 1);
        $novResp = QuestionnaireResponse::first();
        $this->assertSame('2026-11', $novResp->period_key);
        $this->assertSame($planNov->id, $novResp->nutrition_plan_id);
        $this->assertEquals(7.0, $novResp->metric_adherence);

        // 2. Cliente EDITA su respuesta de Noviembre mientras sigue abierto (no crea duplicado)
        $this->post($novSubmitUrl, [
            'period_key' => '2026-11',
            'answers' => [
                $qAdh->id => '75%',
                $qHun->id => '7',
                $qDig->id => 'Buena',
                $qHyd->id => '2.4 litros',
                $qEne->id => '7',
            ],
        ])->assertOk();

        $this->assertDatabaseCount('questionnaire_responses', 1);
        $novResp->refresh();
        $this->assertEquals(7.5, $novResp->metric_adherence);

        // 3. Coach cierra el periodo de Noviembre -> cliente ya no puede editarlo
        $this->actingAs($coach)
            ->patch(route('admin.questionnaires.responses.toggle-close', ['questionnaire' => $questionnaire->id, 'response' => $novResp->id]))
            ->assertRedirect();

        $novResp->refresh();
        $this->assertTrue($novResp->is_closed);

        $this->post($novSubmitUrl, [
            'period_key' => '2026-11',
            'answers' => [$qAdh->id => '100%'],
        ])->assertRedirect();

        $novResp->refresh();
        $this->assertEquals(7.5, $novResp->metric_adherence); // No se modificó

        // 4. Cliente responde Diciembre 2026 -> se guarda histórico sin sobrescribir Noviembre
        $decSubmitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
            'period' => '2026-12',
        ], absolute: false);

        $this->post($decSubmitUrl, [
            'period_key' => '2026-12',
            'answers' => [
                $qAdh->id => '90%',
                $qHun->id => '8',
                $qDig->id => 'Excelente',
                $qHyd->id => '3 litros',
                $qEne->id => '9',
            ],
        ])->assertOk();

        $this->assertDatabaseCount('questionnaire_responses', 2);

        // 5. Verificar cálculo de tendencias y vista del coach con nota clínica
        $trends = app(QuestionnaireEvaluationService::class)->buildClientTrends($client, $coach->id);
        $this->assertCount(2, $trends['periods']);
        $this->assertEquals('up', $trends['summary']['adherence']['direction']);
        $this->assertEquals(9.0, $trends['summary']['adherence']['latest']);
        $this->assertEquals(1.5, $trends['summary']['adherence']['delta']);
        $this->assertEquals(79.0, $trends['periods'][0]['progress']['weight']);

        $this->actingAs($coach)
            ->get(route('admin.questionnaires.show', ['questionnaire' => $questionnaire->id, 'trend_client_id' => $client->id]))
            ->assertOk()
            ->assertSee('Tendencias de Seguimiento por Cliente')
            ->assertSee('Plan Noviembre Definición')
            ->assertSee('por sí solas no determinan si el plan nutricional está funcionando');

        // 6. En el historial de progreso del cliente, cada evaluación muestra las respuestas del cuestionario de ese periodo
        $this->actingAs($coach)
            ->get(route('admin.users.progress', $client))
            ->assertOk()
            ->assertSee('Revisión Mensual Nutricional')
            ->assertSee('Excelente')
            ->assertSee('75%');
    }

    public function test_editing_questionnaire_preserves_question_ids_and_historical_responses(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'client', 'coach_id' => $coach->id, 'is_active' => true]);

        $questionnaire = CoachQuestionnaire::create([
            'coach_id' => $coach->id,
            'title' => 'Check-in Base',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => true,
        ]);

        $q1 = QuestionnaireQuestion::create([
            'coach_questionnaire_id' => $questionnaire->id,
            'question_text' => '¿Cómo estuvo tu energía?',
            'question_type' => 'open',
            'sort_order' => 0,
        ]);

        // Cliente contesta Diciembre 2026
        $submitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
            'period' => '2026-12',
        ], absolute: false);

        $this->post($submitUrl, [
            'period_key' => '2026-12',
            'answers' => [$q1->id => 'Excelente energía todo el mes'],
        ])->assertOk();

        // Coach edita el cuestionario existente (renombra q1 y agrega q2)
        $this->actingAs($coach)
            ->put(route('admin.questionnaires.update', $questionnaire), [
                'title' => 'Check-in Base Actualizado',
                'type' => CoachQuestionnaire::TYPE_REVIEW,
                'is_active' => 1,
                'questions' => json_encode([
                    ['id' => $q1->id, 'question_text' => '¿Cómo estuvo tu energía diaria?', 'question_type' => 'open', 'is_required' => true, 'options' => []],
                    ['id' => null, 'question_text' => '¿Dormiste bien?', 'question_type' => 'checkbox', 'is_required' => true, 'options' => ['Sí', 'No']],
                ]),
            ])
            ->assertRedirect(route('admin.questionnaires.show', $questionnaire));

        // 1. La pregunta original conservó su mismo ID (editada en sitio, no borrada)
        $q1->refresh();
        $this->assertSame('¿Cómo estuvo tu energía diaria?', $q1->question_text);
        $this->assertSame(2, $questionnaire->questions()->count());

        // 2. La respuesta histórica sigue intacta con su texto original guardado
        $resp = QuestionnaireResponse::first();
        $this->assertSame('Excelente energía todo el mes', $resp->answers[0]['answer_text']);

        // 3. Al abrir el formulario público del periodo abierto, precarga la respuesta existente sin romperse
        $showUrl = URL::signedRoute('questionnaires.public.show', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
            'period' => '2026-12',
        ], absolute: false);

        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Excelente energía todo el mes')
            ->assertSee('¿Dormiste bien?');
    }

    public function test_coach_can_send_questionnaire_app_alert_from_users_table(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $client = User::factory()->create(['role' => 'client', 'coach_id' => $coach->id, 'is_active' => true]);

        $questionnaire = CoachQuestionnaire::create([
            'coach_id' => $coach->id,
            'title' => 'Check-in Mensual App',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => true,
        ]);
        QuestionnaireQuestion::create([
            'coach_questionnaire_id' => $questionnaire->id,
            'question_text' => '¿Cómo te sentiste?',
            'question_type' => 'open',
            'sort_order' => 0,
        ]);

        // Coach dispara alerta desde la tabla de usuarios
        $this->actingAs($coach)
            ->postJson(route('admin.users.send-questionnaire-alert', $client), [
                'questionnaire_id' => $questionnaire->id,
            ])
            ->assertOk()
            ->assertJsonFragment(['message' => "Alerta enviada a la app de {$client->name} para contestar \"Check-in Mensual App\"."]);

        // La app móvil del cliente recibe la alerta pendiente en /api/questionnaires/pending-alerts
        Sanctum::actingAs($client);
        $this->getJson('/api/questionnaires/pending-alerts')
            ->assertOk()
            ->assertJsonPath('has_pending_review', true)
            ->assertJsonCount(1, 'pending_reviews')
            ->assertJsonPath('pending_reviews.0.questionnaire.id', $questionnaire->id);

        // Cuando el cliente contesta el cuestionario, aparece la alerta en el panel del coach
        $submitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $questionnaire->id,
            'client' => $client->id,
            'period' => '2026-12',
        ], absolute: false);

        $this->post($submitUrl, [
            'period_key' => '2026-12',
            'answers' => [$questionnaire->questions()->first()->id => 'Muy bien'],
        ])->assertOk();

        $this->actingAs($coach)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('¡Un cliente contestó un cuestionario!')
            ->assertSee('Check-in Mensual App');

        // Al abrir el cuestionario, la alerta se marca como vista automáticamente
        $this->actingAs($coach)
            ->get(route('admin.questionnaires.show', $questionnaire))
            ->assertOk();

        $this->actingAs($coach)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('¡Un cliente contestó un cuestionario!');
    }
}
