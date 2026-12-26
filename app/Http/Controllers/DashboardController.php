<?php

namespace App\Http\Controllers;

use App\Support\HomeSummary;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', HomeSummary::for(auth()->user()));
    }
}
