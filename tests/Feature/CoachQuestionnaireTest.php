<?php

namespace Tests\Feature;

use App\Models\CoachQuestionnaire;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoachQuestionnaireTest extends TestCase
{
    use RefreshDatabase;

    protected User $coach;
    protected User $otherCoach;
    protected User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coach = User::factory()->create([
            'role' => 'coach',
            'is_active' => true,
        ]);

        $this->otherCoach = User::factory()->create([
            'role' => 'coach',
            'is_active' => true,
        ]);

        $this->client = User::factory()->create([
            'role' => 'client',
            'coach_id' => $this->coach->id,
            'is_active' => true,
        ]);
    }

    public function test_coach_can_create_onboarding_questionnaire_with_open_and_checkbox_questions(): void
    {
        $payload = [
            'title' => 'Cuestionario Base Nuevos Clientes',
            'description' => 'Cuéntame sobre tus objetivos y experiencia.',
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'is_active' => 1,
            'questions' => json_encode([
                [
                    'question_text' => '¿Cuál es tu historial de entrenamiento y lesiones?',
                    'question_type' => 'open',
                    'is_required' => true,
                    'options' => [],
                ],
                [
                    'question_text' => 'Selecciona tus objetivos principales',
                    'question_type' => 'checkbox',
                    'is_required' => true,
                    'options' => ['Pérdida de grasa', 'Ganancia muscular', 'Mejorar rendimiento'],
                ],
            ]),
        ];

        $response = $this->actingAs($this->coach)->post(route('admin.questionnaires.store'), $payload);

        $questionnaire = CoachQuestionnaire::where('coach_id', $this->coach->id)->firstOrFail();
        $response->assertRedirect(route('admin.questionnaires.show', $questionnaire));
        $response->assertSessionHas('success');

        $this->assertEquals(CoachQuestionnaire::TYPE_ONBOARDING, $questionnaire->type);
        $this->assertCount(2, $questionnaire->questions);
        $this->assertEquals('open', $questionnaire->questions[0]->question_type);
        $this->assertEquals('checkbox', $questionnaire->questions[1]->question_type);
        $this->assertEquals(
            ['Pérdida de grasa', 'Ganancia muscular', 'Mejorar rendimiento'],
            $questionnaire->questions[1]->options
        );
    }

    public function test_coach_can_create_review_questionnaire(): void
    {
        $payload = [
            'title' => 'Check-in de Revisión Mensual',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => 1,
            'questions' => [
                [
                    'question_text' => '¿Cómo te sentiste con el plan este mes?',
                    'question_type' => 'open',
                    'is_required' => true,
                ],
                [
                    'question_text' => 'Aspectos cumplidos esta revisión',
                    'question_type' => 'checkbox',
                    'is_required' => true,
                    'options' => ['Entrenamientos', 'Alimentación', 'Descanso 7h+', 'Pasos diarios'],
                ],
            ],
        ];

        $response = $this->actingAs($this->coach)->post(route('admin.questionnaires.store'), $payload);

        $questionnaire = CoachQuestionnaire::where('type', CoachQuestionnaire::TYPE_REVIEW)->firstOrFail();
        $response->assertRedirect(route('admin.questionnaires.show', $questionnaire));
        $this->assertEquals($this->coach->id, $questionnaire->coach_id);
        $this->assertCount(2, $questionnaire->questions);
    }

    public function test_checkbox_question_without_options_fails_validation(): void
    {
        $payload = [
            'title' => 'Cuestionario Inválido',
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'questions' => [
                [
                    'question_text' => 'Pregunta sin opciones',
                    'question_type' => 'checkbox',
                    'is_required' => true,
                    'options' => [],
                ],
            ],
        ];

        $response = $this->actingAs($this->coach)->post(route('admin.questionnaires.store'), $payload);
        $response->assertSessionHasErrors('questions.0.options');
    }

    public function test_coach_cannot_access_other_coach_questionnaire(): void
    {
        $questionnaire = CoachQuestionnaire::create([
            'coach_id' => $this->otherCoach->id,
            'title' => 'Cuestionario Privado de Otro Coach',
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->coach)->get(route('admin.questionnaires.show', $questionnaire));
        $response->assertStatus(403);
    }

    public function test_client_can_fetch_onboarding_and_review_questionnaires_and_submit_answers_via_api(): void
    {
        $onboarding = CoachQuestionnaire::create([
            'coach_id' => $this->coach->id,
            'title' => 'Valoración Inicial',
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'is_active' => true,
        ]);

        $qOpen = $onboarding->questions()->create([
            'question_text' => '¿Tienes alguna lesión?',
            'question_type' => 'open',
            'is_required' => true,
            'sort_order' => 0,
        ]);

        $qCheck = $onboarding->questions()->create([
            'question_text' => 'Días disponibles para entrenar',
            'question_type' => 'checkbox',
            'options' => ['Lunes', 'Miércoles', 'Viernes', 'Sábado'],
            'is_required' => true,
            'sort_order' => 1,
        ]);

        CoachQuestionnaire::create([
            'coach_id' => $this->coach->id,
            'title' => 'Check-in Quincenal',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->client);

        // Filtrar por nuevos clientes (onboarding)
        $listOnboarding = $this->getJson('/api/questionnaires?type=onboarding');
        $listOnboarding->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Valoración Inicial')
            ->assertJsonPath('0.already_submitted', false);

        // Filtrar por cada revisión (review)
        $listReview = $this->getJson('/api/questionnaires?type=review');
        $listReview->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Check-in Quincenal');

        // Enviar respuestas del cliente
        $submit = $this->postJson("/api/questionnaires/{$onboarding->id}/responses", [
            'answers' => [
                [
                    'question_id' => $qOpen->id,
                    'answer_text' => 'Ninguna lesión actualmente.',
                ],
                [
                    'question_id' => $qCheck->id,
                    'selected_options' => ['Lunes', 'Miércoles', 'Viernes'],
                ],
            ],
        ]);

        $submit->assertStatus(201)
            ->assertJsonPath('client_id', $this->client->id)
            ->assertJsonPath('answers.0.answer_text', 'Ninguna lesión actualmente.')
            ->assertJsonPath('answers.1.selected_options', ['Lunes', 'Miércoles', 'Viernes']);

        // Verificar que ahora aparece como already_submitted = true
        $afterSubmit = $this->getJson('/api/questionnaires?type=onboarding');
        $afterSubmit->assertStatus(200)
            ->assertJsonPath('0.already_submitted', true)
            ->assertJsonPath('0.submissions_count', 1);

        // Coach consulta las respuestas de sus clientes vía API
        Sanctum::actingAs($this->coach);
        $coachResponses = $this->getJson("/api/questionnaires/{$onboarding->id}/responses");
        $coachResponses->assertStatus(200)->assertJsonCount(1);
    }

    public function test_coach_can_record_client_response_from_admin_panel(): void
    {
        $review = CoachQuestionnaire::create([
            'coach_id' => $this->coach->id,
            'title' => 'Revisión Semanal',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => true,
        ]);

        $qOpen = $review->questions()->create([
            'question_text' => 'Comentarios de la semana',
            'question_type' => 'open',
            'is_required' => true,
            'sort_order' => 0,
        ]);

        $qCheck = $review->questions()->create([
            'question_text' => 'Hábitos cumplidos',
            'question_type' => 'checkbox',
            'options' => ['Agua 2L+', 'Sueño 8h', 'Dieta 90%+'],
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->coach)->post(route('admin.questionnaires.responses.store', $review), [
            'client_id' => $this->client->id,
            'answers' => [
                $qOpen->id => 'Buena energía durante todos los entrenamientos.',
                $qCheck->id => ['Agua 2L+', 'Dieta 90%+'],
            ],
        ]);

        $response->assertRedirect(route('admin.questionnaires.show', $review));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('questionnaire_responses', [
            'coach_questionnaire_id' => $review->id,
            'client_id' => $this->client->id,
        ]);
    }

    public function test_coach_can_import_pdf_create_questionnaire_and_delete_temp_pdf(): void
    {
        $html = '
            <html><body style="font-family: DejaVu Sans, sans-serif;">
                <p>1. Informacion personal</p>
                <p>1. Nombre completo</p>
                <p>2. Cual es tu actividad diaria?</p>
                <p>- Sedentaria</p>
                <p>- Moderadamente activa</p>
                <p>- Muy activa</p>
                <p>3. Tienes alguna lesion actual?</p>
                <p>- Si</p>
                <p>- No</p>
            </body></html>
        ';
        $pdfBytes = Pdf::loadHTML($html)->output();
        $file = UploadedFile::fake()->createWithContent('Cuestionario_Base_Coach.pdf', $pdfBytes);

        // Limpiar cualquier archivo previo
        Storage::disk('local')->deleteDirectory('temp_questionnaires');

        // 1) Importar en modo preview (JSON) para el constructor
        $previewResp = $this->actingAs($this->coach)
            ->postJson(route('admin.questionnaires.import-pdf'), [
                'pdf_file' => $file,
            ]);

        $previewResp->assertStatus(200)
            ->assertJsonPath('pdf_deleted', true)
            ->assertJsonPath('title_suggestion', 'Cuestionario Base Coach');

        $this->assertGreaterThanOrEqual(3, $previewResp->json('total_count'));
        $this->assertGreaterThanOrEqual(2, $previewResp->json('checkbox_count'));
        $this->assertEmpty(
            Storage::disk('local')->files('temp_questionnaires'),
            'El PDF temporal debe haberse eliminado inmediatamente después de leerlo.'
        );

        // 2) Importar creando directamente el cuestionario
        $file2 = UploadedFile::fake()->createWithContent('Revision_Mensual.pdf', $pdfBytes);
        $directResp = $this->actingAs($this->coach)
            ->post(route('admin.questionnaires.import-pdf'), [
                'pdf_file' => $file2,
                'create_directly' => 1,
                'type' => CoachQuestionnaire::TYPE_REVIEW,
                'title' => 'Revisión desde PDF',
            ]);

        $created = CoachQuestionnaire::where('title', 'Revisión desde PDF')->firstOrFail();
        $directResp->assertRedirect(route('admin.questionnaires.edit', $created));
        $this->assertEquals(CoachQuestionnaire::TYPE_REVIEW, $created->type);
        $this->assertGreaterThanOrEqual(3, $created->questions()->count());
        $this->assertEmpty(
            Storage::disk('local')->files('temp_questionnaires'),
            'El PDF temporal debe eliminarse también al crear directamente.'
        );
    }

    public function test_coach_can_import_pdf_via_api_and_pdf_is_deleted(): void
    {
        $html = '
            <html><body style="font-family: DejaVu Sans, sans-serif;">
                <p>1. Cual es tu objetivo principal?</p>
                <p>- Hipertrofia</p>
                <p>- Perdida de grasa</p>
                <p>2. Cuantos dias entrenas por semana?</p>
            </body></html>
        ';
        $pdfBytes = Pdf::loadHTML($html)->output();
        $file = UploadedFile::fake()->createWithContent('Cuestionario_API.pdf', $pdfBytes);

        Storage::disk('local')->deleteDirectory('temp_questionnaires');

        Sanctum::actingAs($this->coach);
        $response = $this->post('/api/questionnaires/import-pdf', [
            'pdf_file' => $file,
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'title' => 'Cuestionario API PDF',
            'create_directly' => 1,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('pdf_deleted', true)
            ->assertJsonPath('questionnaire.title', 'Cuestionario API PDF');

        $this->assertEmpty(
            Storage::disk('local')->files('temp_questionnaires'),
            'El PDF temporal debe eliminarse después de procesarlo vía API.'
        );
    }

    public function test_coach_can_fill_onboarding_questionnaire_when_creating_new_client(): void
    {
        $onboarding = CoachQuestionnaire::create([
            'coach_id' => $this->coach->id,
            'title' => 'Cuestionario Inicial Consulta',
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'is_active' => true,
        ]);

        $qOpen = $onboarding->questions()->create([
            'question_text' => 'Ocupación',
            'question_type' => 'open',
            'is_required' => false,
            'sort_order' => 0,
        ]);

        $qCheck = $onboarding->questions()->create([
            'question_text' => 'Objetivo principal',
            'question_type' => 'checkbox',
            'options' => ['Hipertrofia muscular', 'Pérdida de grasa'],
            'is_required' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->coach)->post(route('admin.users.store'), [
            'username' => 'nuevo_atleta_1',
            'name' => 'Nuevo Atleta',
            'email' => 'nuevo.atleta@example.com',
            'password' => 'password123',
            'questionnaire_id' => $onboarding->id,
            'questionnaire_answers' => [
                $qOpen->id => 'Ingeniero',
                $qCheck->id => ['Hipertrofia muscular'],
            ],
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $newClient = User::where('username', 'nuevo_atleta_1')->firstOrFail();
        $this->assertDatabaseHas('questionnaire_responses', [
            'coach_questionnaire_id' => $onboarding->id,
            'client_id' => $newClient->id,
        ]);
    }

    public function test_client_can_fill_questionnaire_via_signed_web_link_and_unsigned_is_rejected(): void
    {
        $onboarding = CoachQuestionnaire::create([
            'coach_id' => $this->coach->id,
            'title' => 'Cuestionario Web Firmado',
            'type' => CoachQuestionnaire::TYPE_ONBOARDING,
            'is_active' => true,
        ]);

        $qOpen = $onboarding->questions()->create([
            'question_text' => '¿Cuál es tu horario disponible?',
            'question_type' => 'open',
            'is_required' => false,
            'sort_order' => 0,
        ]);

        $qCheck = $onboarding->questions()->create([
            'question_text' => '¿Dónde entrenarás?',
            'question_type' => 'checkbox',
            'options' => ['Gimnasio comercial', 'Casa'],
            'is_required' => false,
            'sort_order' => 1,
        ]);

        // Sin firma -> 403
        $unsigned = $this->get("/cuestionario/{$onboarding->id}/cliente/{$this->client->id}");
        $unsigned->assertStatus(403);

        // Con enlace firmado relativo -> 200
        $signedShowUrl = URL::signedRoute('questionnaires.public.show', [
            'questionnaire' => $onboarding->id,
            'client' => $this->client->id,
        ], absolute: false);
        $this->get($signedShowUrl)
            ->assertStatus(200)
            ->assertSee('Cuestionario Web Firmado')
            ->assertSee($this->client->name);

        // Enviar respuestas por enlace firmado relativo -> 200 y guardado en BD
        $signedSubmitUrl = URL::signedRoute('questionnaires.public.submit', [
            'questionnaire' => $onboarding->id,
            'client' => $this->client->id,
        ], absolute: false);

        $this->post($signedSubmitUrl, [
            'answers' => [
                $qOpen->id => 'Por las mañanas 7:00 AM',
                $qCheck->id => ['Gimnasio comercial'],
            ],
        ])
            ->assertStatus(200)
            ->assertSee('¡Respuestas enviadas!');

        $this->assertDatabaseHas('questionnaire_responses', [
            'coach_questionnaire_id' => $onboarding->id,
            'client_id' => $this->client->id,
        ]);
    }

    public function test_coach_can_activate_review_alert_on_evaluation_and_client_completes_it(): void
    {
        $review = CoachQuestionnaire::create([
            'coach_id' => $this->coach->id,
            'title' => 'Seguimiento Mensual',
            'type' => CoachQuestionnaire::TYPE_REVIEW,
            'is_active' => true,
        ]);

        $qOpen = $review->questions()->create([
            'question_text' => '¿Cómo fue tu adherencia este mes?',
            'question_type' => 'open',
            'is_required' => false,
            'sort_order' => 0,
        ]);

        // 1. El coach registra una evaluación activando la alerta de cuestionario de seguimiento
        $resp = $this->actingAs($this->coach)->post(route('admin.users.progress.store', $this->client), [
            'recorded_at' => now()->format('Y-m-d'),
            'weight' => 78.5,
            'comments' => 'Buena evolución mensual',
            'request_review_questionnaire' => 1,
            'review_questionnaire_id' => $review->id,
        ]);
        $resp->assertRedirect();

        $log = \App\Models\ClientProgressLog::where('client_id', $this->client->id)->latest()->firstOrFail();
        $this->assertTrue($log->request_review_questionnaire);
        $this->assertEquals($review->id, $log->review_questionnaire_id);
        $this->assertNull($log->review_questionnaire_completed_at);

        // 2. El cliente consulta alertas pendientes desde la API móvil -> aparece la alerta activa
        Sanctum::actingAs($this->client);
        $alertsResp = $this->getJson('/api/questionnaires/pending-alerts');
        $alertsResp->assertStatus(200)
            ->assertJsonPath('has_pending_review', true)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('pending_reviews.0.progress_log_id', $log->id)
            ->assertJsonPath('pending_reviews.0.questionnaire.title', 'Seguimiento Mensual');

        // 3. El cliente responde el cuestionario de revisión vía API -> alerta se marca completada automáticamente
        $submitResp = $this->postJson("/api/questionnaires/{$review->id}/responses", [
            'client_progress_log_id' => $log->id,
            'answers' => [
                ['question_id' => $qOpen->id, 'answer_text' => 'Cumplí al 95%'],
            ],
        ]);
        $submitResp->assertStatus(201);

        $this->assertNotNull($log->fresh()->review_questionnaire_completed_at);

        // 4. Al volver a consultar alertas pendientes -> ya no aparece
        $afterResp = $this->getJson('/api/questionnaires/pending-alerts');
        $afterResp->assertStatus(200)
            ->assertJsonPath('has_pending_review', false)
            ->assertJsonPath('count', 0);
    }
}
