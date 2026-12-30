<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiDocumentConsentController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasAiDocumentConsent()) {
            $user->grantAiDocumentConsent();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'consented_at' => $user->ai_document_consent_at?->toIso8601String(),
            ]);
        }

        return back()->with('success', 'Has aceptado el permiso para leer documentos con IA.');
    }

    public function destroy(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->revokeAiDocumentConsent();

        if ($request->expectsJson()) {
            return response()->json(['revoked' => true]);
        }

        return back()->with('success', 'Has retirado el permiso para leer documentos con IA.');
    }
}
