<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Analytics;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
            Analytics::record(Analytics::EMAIL_VERIFIED);
        }

        // Un recién llegado sin coches va directo a añadir el primero.
        return redirect()->intended($this->nextStep($user));
    }

    private function nextStep(User $user): string
    {
        $hasVehicles = Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $user->id))->exists();

        return $hasVehicles
            ? route('dashboard', absolute: false).'?verified=1'
            : route('vehicles.create', absolute: false);
    }
}
