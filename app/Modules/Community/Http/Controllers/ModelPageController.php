<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Services\ModelPageService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModelPageController extends Controller
{
    public function __construct(private readonly ModelPageService $models) {}

    public function show(Request $request, string $brand, string $model): Response
    {
        $page = $this->models->build($brand, $model, $request->user());

        abort_if($page === null, 404);

        return Inertia::render('Models/Show', [
            'meta' => [
                'title' => "{$page['brand']} {$page['model']}",
                'description' => "Temas del foro, coches del club, guías y talleres de {$page['brand']} {$page['model']}.",
                'private' => true,
            ],
            ...$page,
        ]);
    }
}
