<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Services\CommunityActivityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function __construct(private readonly CommunityActivityService $activity) {}

    public function index(Request $request): Response
    {
        $tab = $request->validate([
            'tab' => ['nullable', Rule::in(CommunityActivityService::TABS)],
        ])['tab'] ?? CommunityActivityService::TAB_ALL;

        return Inertia::render('Community/Activity', [
            'meta' => [
                'title' => 'Actividad reciente',
                'description' => 'Lo último del foro, las rutas, las quedadas y el club de coches.',
            ],
            'tab' => $tab,
            ...$this->activity->feed($request->user(), $tab === CommunityActivityService::TAB_FOLLOWING),
        ]);
    }
}
