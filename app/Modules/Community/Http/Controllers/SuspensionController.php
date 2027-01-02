<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Actions\SuspendUserAction;
use App\Support\SearchText;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SuspensionController extends Controller
{
    public function __construct(private readonly SuspendUserAction $suspensions) {}

    public function users(Request $request): JsonResponse
    {
        Gate::authorize('moderate-community');

        $term = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));

        $users = User::query()
            ->with('roles:id,name')
            ->when($term !== '', function ($query) use ($term) {
                $like = SearchText::likePattern($term);
                $query->where(fn ($search) => $search
                    ->whereRaw(SearchText::like('name'), [$like])
                    ->orWhereRaw(SearchText::like('email'), [$like]));
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'name', 'email', 'suspended_at', 'suspended_until', 'suspension_reason'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'suspended' => $user->isSuspended(),
                'until' => $user->isSuspended() ? $user->suspended_until?->toIso8601String() : null,
                'reason' => $user->isSuspended() ? $user->suspension_reason : null,
                'superadmin' => $user->roles->contains('name', 'superadmin'),
                'can_suspend' => ! $user->roles->contains('name', 'superadmin') && $user->id !== $request->user()->id,
            ]);

        return response()->json(['users' => $users]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('moderate-community');

        $data = $request->validate([
            'duration' => ['required', Rule::in(array_keys(SuspendUserAction::DURATIONS))],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'duration.required' => 'Elige cuánto dura la suspensión.',
            'duration.in' => 'Elige cuánto dura la suspensión.',
            'reason.required' => 'Escribe el motivo de la suspensión.',
            'reason.min' => 'Escribe un motivo un poco más claro.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ]);

        try {
            $this->suspensions->suspend($request->user(), $user, $data['duration'], $data['reason']);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Cuenta suspendida.');
    }

    public function lift(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('moderate-community');

        $this->suspensions->lift($user);

        return back()->with('success', 'Suspensión levantada.');
    }
}
