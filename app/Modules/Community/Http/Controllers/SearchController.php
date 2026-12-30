<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Http\Requests\CommunitySearchRequest;
use App\Modules\Community\Services\CommunitySearchService;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(CommunitySearchRequest $request, CommunitySearchService $search): Response
    {
        $query = CommunitySearchService::normalize((string) ($request->validated('q') ?? ''));
        $tooShort = CommunitySearchService::isTooShort($query);

        return Inertia::render('Community/Search', [
            'meta' => [
                'title' => 'Buscar en la comunidad',
                'description' => 'Busca a la vez en el foro, las rutas, las quedadas y los coches del club.',
                'private' => true,
            ],
            'query' => $query,
            'message' => $tooShort ? CommunitySearchService::SHORT_QUERY_MESSAGE : null,
            'groups' => $tooShort ? [] : $search->search($request->user(), $query),
        ]);
    }
}
