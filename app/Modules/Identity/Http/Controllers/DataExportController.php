<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\DeleteAccountAction;
use App\Modules\Identity\Actions\ExportUserDataAction;
use App\Support\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DataExportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Settings/DataExport');
    }

    public function export(Request $request, ExportUserDataAction $action): JsonResponse
    {
        $filename = $action->execute($request->user());

        return response()->json([
            'url' => route('data-export.download', ['file' => $filename]),
            'expires_at' => now()->addHours(24)->toIso8601String(),
        ]);
    }

    public function download(string $file)
    {
        $user = auth()->user();
        $pattern = sprintf('/^user-data-%d-\d{4}-\d{2}-\d{2}\.zip$/', $user->id);

        abort_unless(
            basename($file) === $file
                && preg_match($pattern, $file) === 1
                && Storage::disk('local')->exists(ExportUserDataAction::DIRECTORY.'/'.$file),
            404
        );

        return Storage::disk('local')->download(ExportUserDataAction::DIRECTORY.'/'.$file);
    }

    public function deleteAccount(Request $request, DeleteAccountAction $action): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->subscribed('default')) {
            return back()->withErrors([
                'subscription' => 'Tienes una suscripción de pago activa. Cancélala antes de eliminar tu cuenta.',
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $action->execute($user);

        SecurityLog::record(SecurityLog::ACCOUNT_DELETED, $user->id);

        return redirect('/');
    }
}
