<?php

namespace App\Http\Controllers;

use App\Modules\Identity\Models\Garage;
use App\Support\HomeSummary;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', HomeSummary::for(auth()->user()));
    }

    public function mobileIndex(): Response
    {
        return Inertia::render('Mobile/Dashboard/Index', HomeSummary::for(auth()->user()));
    }

    public function mobileProfile(): Response
    {
        $user = auth()->user();

        $garages = Garage::where('user_id', $user->id)->get(['id', 'name']);

        return Inertia::render('Mobile/Profile/Index', [
            'user' => $user,
            'garages' => $garages,
        ]);
    }
}
