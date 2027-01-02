<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureUserNotSuspended
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if ($user === null || ! $user->isSuspended()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => User::SUSPENDED_ACTION_ERROR], 403);
        }

        return back()->with('error', User::SUSPENDED_ACTION_ERROR);
    }
}
