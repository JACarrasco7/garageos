<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Services\ModelPageService;
use App\Support\Seo;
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

        $hasContent = $page['topics']->total() > 0
            || $page['cars']->total() > 0
            || $page['guides']->total() > 0
            || $page['workshops']->total() > 0;
        $url = $page['url'] ?? route('models.show', ['brand' => $brand, 'model' => $model]);

        return Inertia::render('Models/Show', [
            'meta' => [
                'title' => "{$page['brand']} {$page['model']}",
                'description' => "Temas del foro, coches del club, guías y talleres de {$page['brand']} {$page['model']}.",
                'canonical' => $url,
                // Un modelo sin nada que enseñar no se indexa.
                'private' => ! $hasContent,
                'jsonld' => [Seo::breadcrumbs([
                    ['name' => 'Inicio', 'url' => url('/')],
                    ['name' => "{$page['brand']} {$page['model']}", 'url' => $url],
                ])],
            ],
            ...$page,
        ]);
    }
}
