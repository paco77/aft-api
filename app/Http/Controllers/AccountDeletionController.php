<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletionRequest;
use App\Models\User;
use Illuminate\Http\Request;

class AccountDeletionController extends Controller
{
    public function show()
    {
        return view('account-deletion');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:1000',
            'confirm_deletion' => 'accepted',
        ], [
            'email.required' => 'Ingresa el correo electrónico asociado a tu cuenta.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'confirm_deletion.accepted' => 'Debes confirmar que comprendes que la eliminación es permanente.',
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        $deletionRequest = AccountDeletionRequest::create([
            'user_id' => $user?->id,
            'email' => $email,
            'name' => !empty($validated['name']) ? trim($validated['name']) : ($user?->name),
            'reason' => !empty($validated['reason']) ? trim($validated['reason']) : null,
            'status' => 'pending',
            'ip_address' => $request->ip(),
            'requested_at' => now(),
        ]);

        return redirect()
            ->route('account-deletion.show')
            ->with('deletion_success', [
                'folio' => 'DEL-' . str_pad((string) $deletionRequest->id, 6, '0', STR_PAD_LEFT),
                'email' => $email,
            ]);
    }
}
