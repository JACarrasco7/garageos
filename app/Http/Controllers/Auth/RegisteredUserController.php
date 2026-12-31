<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Support\Analytics;
use App\Support\MailDelivery;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    private const DEFAULT_ROLE = 'user';

    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'gdpr_consent' => true,
                'gdpr_consent_at' => now(),
            ]);

            $user->assignRole(self::DEFAULT_ROLE);

            return $user;
        });

        $mailSent = MailDelivery::attempt(fn () => event(new Registered($user)));

        Auth::login($user);

        Analytics::record(Analytics::REGISTER);

        // Lo primero que falta es el coche; si venía de un enlace (un traspaso), se respeta.
        $redirect = redirect()->intended(route('vehicles.create', absolute: false));

        return $mailSent ? $redirect : $redirect->with('error', MailDelivery::FAILURE_MESSAGE);
    }
}
