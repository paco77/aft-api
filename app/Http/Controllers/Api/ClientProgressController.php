<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientProgressLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use App\Traits\ImageUploadTrait;

class ClientProgressController extends Controller
{
    use ImageUploadTrait;
    public function index(Request $request, User $client)
    {
        // Verificar que el cliente pertenece al coach logueado o que el usuario sea el propio cliente
        $user = $request->user();
        if ($user->role === 'coach' && $client->coach_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'client' && $user->id !== $client->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->isIndependent() && $user->id !== $client->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $logs = $client->progressLogs()->latest('recorded_at')->get();
        return response()->json($logs);
    }

    public function store(Request $request, User $client)
    {
        // Solo el coach de este cliente (o el propio usuario independiente) puede agregar progreso
        $user = $request->user();
        if (!$this->canManageProgress($user, $client)) {
            return response()->json(['message' => 'Unauthorized. Solo el coach puede registrar el progreso.'], 403);
        }

        $validated = $request->validate([
            'weight' => 'nullable|numeric',
            'measurements' => 'nullable|json',
            'front_photo' => 'nullable|image|max:20480',
            'side_photo' => 'nullable|image|max:20480',
            'back_photo' => 'nullable|image|max:20480',
            'comments' => 'nullable|string',
            'recorded_at' => 'required|date',
            'request_review_questionnaire' => 'nullable|boolean',
            'review_questionnaire_id' => 'nullable|integer|exists:coach_questionnaires,id',
        ]);

        $requestAlert = $request->boolean('request_review_questionnaire');
        $reviewQId = null;
        if ($requestAlert) {
            $coachIdForReview = $client->coach_id ?: $user->id;
            $reviewQId = !empty($validated['review_questionnaire_id'])
                ? (int) $validated['review_questionnaire_id']
                : \App\Models\CoachQuestionnaire::where('coach_id', $coachIdForReview)
                    ->where('type', \App\Models\CoachQuestionnaire::TYPE_REVIEW)
                    ->where('is_active', true)
                    ->latest()
                    ->value('id');
        }

        $logData = [
            'client_id' => $client->id,
            'coach_id' => $user->id,
            'weight' => $validated['weight'] ?? null,
            'measurements' => isset($validated['measurements']) ? json_decode($validated['measurements'], true) : null,
            'comments' => $validated['comments'] ?? null,
            'request_review_questionnaire' => $requestAlert && $reviewQId !== null,
            'review_questionnaire_id' => $reviewQId,
            'recorded_at' => $validated['recorded_at'],
        ];

        $progressLog = ClientProgressLog::create($logData);

        $logUpdates = [];
        if ($request->hasFile('front_photo')) {
            $logUpdates['front_photo_path'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$client->id}/progress/{$progressLog->id}", 'front');
        }
        if ($request->hasFile('side_photo')) {
            $logUpdates['side_photo_path'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$client->id}/progress/{$progressLog->id}", 'side');
        }
        if ($request->hasFile('back_photo')) {
            $logUpdates['back_photo_path'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$client->id}/progress/{$progressLog->id}", 'back');
        }

        if (!empty($logUpdates)) {
            $progressLog->update($logUpdates);
        }

        return response()->json($progressLog, 201);
    }

    public function update(Request $request, User $client, ClientProgressLog $progress)
    {
        $user = $request->user();
        if (!$this->canManageProgress($user, $client)) {
            return response()->json(['message' => 'Unauthorized. Solo el coach puede modificar el progreso.'], 403);
        }

        if ($progress->client_id !== $client->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'weight' => 'nullable|numeric',
            'measurements' => 'nullable|json',
            'front_photo' => 'nullable|image|max:20480',
            'side_photo' => 'nullable|image|max:20480',
            'back_photo' => 'nullable|image|max:20480',
            'comments' => 'nullable|string',
            'recorded_at' => 'nullable|date',
        ]);

        $logUpdates = [];
        if (array_key_exists('weight', $validated)) $logUpdates['weight'] = $validated['weight'];
        if (array_key_exists('measurements', $validated)) $logUpdates['measurements'] = isset($validated['measurements']) ? json_decode($validated['measurements'], true) : null;
        if (array_key_exists('comments', $validated)) $logUpdates['comments'] = $validated['comments'];
        if (array_key_exists('recorded_at', $validated)) $logUpdates['recorded_at'] = $validated['recorded_at'];

        // Manejo de eliminación explícita de fotos
        if ($request->boolean('delete_front_photo') || $request->input('delete_front_photo') === '1') {
            if ($progress->front_photo_path) {
                Storage::disk('s3')->delete($progress->front_photo_path);
            }
            $logUpdates['front_photo_path'] = null;
        }
        if ($request->boolean('delete_side_photo') || $request->input('delete_side_photo') === '1') {
            if ($progress->side_photo_path) {
                Storage::disk('s3')->delete($progress->side_photo_path);
            }
            $logUpdates['side_photo_path'] = null;
        }
        if ($request->boolean('delete_back_photo') || $request->input('delete_back_photo') === '1') {
            if ($progress->back_photo_path) {
                Storage::disk('s3')->delete($progress->back_photo_path);
            }
            $logUpdates['back_photo_path'] = null;
        }

        if ($request->hasFile('front_photo')) {
            $logUpdates['front_photo_path'] = $this->processAndStoreImage($request->file('front_photo'), "clients/{$client->id}/progress/{$progress->id}", 'front');
        }
        if ($request->hasFile('side_photo')) {
            $logUpdates['side_photo_path'] = $this->processAndStoreImage($request->file('side_photo'), "clients/{$client->id}/progress/{$progress->id}", 'side');
        }
        if ($request->hasFile('back_photo')) {
            $logUpdates['back_photo_path'] = $this->processAndStoreImage($request->file('back_photo'), "clients/{$client->id}/progress/{$progress->id}", 'back');
        }

        if (!empty($logUpdates)) {
            $progress->update($logUpdates);
        }

        return response()->json($progress);
    }

    public function destroy(Request $request, User $client, ClientProgressLog $progress)
    {
        $user = $request->user();
        if (!$this->canManageProgress($user, $client)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($progress->client_id !== $client->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        // Eliminar fotos asociadas en S3 si existen
        foreach (['front_photo_path', 'side_photo_path', 'back_photo_path'] as $col) {
            if ($progress->{$col}) {
                try {
                    Storage::disk('s3')->delete($progress->{$col});
                } catch (\Throwable $e) {
                    // Ignorar errores de borrado en storage para no bloquear la eliminación del registro
                }
            }
        }

        $progress->delete();

        return response()->json(['message' => 'Registro de progreso eliminado correctamente.']);
    }

    /**
     * Coach de este cliente, admin, o usuario independiente gestionando su propio progreso.
     */
    private function canManageProgress(User $user, User $client): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->role === 'coach' && $client->coach_id === $user->id) {
            return true;
        }

        return $user->isIndependent() && $user->id === $client->id;
    }
}
