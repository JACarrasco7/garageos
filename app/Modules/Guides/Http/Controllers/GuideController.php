<?php

namespace App\Modules\Guides\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Guides\Models\Guide;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GuideController extends Controller
{
    public function index(): Response
    {
        $canManage = Gate::allows('manage-guides');
        $guides = Guide::query()
            ->when(! $canManage, fn ($query) => $query->published())
            ->orderByRaw('CASE WHEN published_at IS NULL THEN 0 ELSE 1 END')
            ->latest('published_at')
            ->get(['id', 'title', 'slug', 'summary', 'published_at']);

        return Inertia::render('Guides/Index', [
            'meta' => [
                'title' => 'Guías de coches',
                'description' => 'ITV, compraventa, importación y mantenimiento, explicado para particulares.',
                'canonical' => route('guides.index'),
                'private' => $guides->isEmpty(),
                'jsonld' => [
                    Seo::breadcrumbs([
                        ['name' => 'Inicio', 'url' => url('/')],
                        ['name' => 'Guías', 'url' => route('guides.index')],
                    ]),
                    ...($guides->isEmpty() ? [] : [[
                        '@context' => 'https://schema.org',
                        '@type' => 'ItemList',
                        'itemListElement' => $guides->values()->map(fn (Guide $guide, int $index) => [
                            '@type' => 'ListItem',
                            'position' => $index + 1,
                            'url' => route('guides.show', $guide->slug),
                            'name' => $guide->title,
                        ])->all(),
                    ]]),
                ],
            ],
            'guides' => $guides,
            'canManage' => $canManage,
        ]);
    }

    public function show(string $slug): Response
    {
        $canManage = Gate::allows('manage-guides');
        $guide = Guide::where('slug', $slug)->when(! $canManage, fn ($query) => $query->published())->firstOrFail();
        $isPublished = $guide->published_at !== null && $guide->published_at->isPast();
        $url = route('guides.show', $guide->slug);

        return Inertia::render('Guides/Show', [
            'meta' => [
                'title' => $guide->title,
                'description' => $guide->summary,
                'canonical' => $url,
                'type' => 'article',
                // Un borrador solo lo ve quien administra: fuera de los buscadores.
                'private' => ! $isPublished,
                'jsonld' => $isPublished ? [
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'Article',
                        'headline' => $guide->title,
                        'description' => $guide->summary,
                        'url' => $url,
                        'mainEntityOfPage' => $url,
                        'datePublished' => $guide->published_at->toIso8601String(),
                        'dateModified' => $guide->updated_at->toIso8601String(),
                        'inLanguage' => 'es-ES',
                        'author' => ['@type' => 'Organization', 'name' => 'GarageOS', 'url' => url('/')],
                        'publisher' => ['@type' => 'Organization', 'name' => 'GarageOS', 'url' => url('/')],
                        'image' => Seo::image(),
                    ],
                    Seo::breadcrumbs([
                        ['name' => 'Inicio', 'url' => url('/')],
                        ['name' => 'Guías', 'url' => route('guides.index')],
                        ['name' => $guide->title, 'url' => $url],
                    ]),
                ] : [],
            ],
            'guide' => [...$guide->only(['id', 'title', 'summary', 'published_at', 'updated_at']), 'html' => $guide->html()],
            'canManage' => $canManage,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Guides/Form');
    }

    public function edit(Guide $guide): Response
    {
        return Inertia::render('Guides/Form', [
            'guide' => [...$guide->only(['id', 'title', 'summary', 'body']), 'published' => $guide->published_at !== null],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $guide = Guide::create([
            ...$data,
            'slug' => Guide::uniqueSlug($data['title']),
            'author_id' => $request->user()->id,
            'published_at' => $request->boolean('published') ? now() : null,
        ]);

        return redirect()->route('guides.show', $guide->slug)->with('success', 'Guía guardada.');
    }

    public function update(Request $request, Guide $guide): RedirectResponse
    {
        $data = $this->validated($request);

        $guide->update([
            ...$data,
            // Una guía publicada conserva su dirección para no romper enlaces.
            'slug' => $guide->published_at ? $guide->slug : Guide::uniqueSlug($data['title'], $guide->id),
            'published_at' => $request->boolean('published') ? ($guide->published_at ?? now()) : null,
        ]);

        return redirect()->route('guides.show', $guide->slug)->with('success', 'Guía guardada.');
    }

    public function destroy(Guide $guide): RedirectResponse
    {
        $guide->delete();

        return redirect()->route('guides.index')->with('success', 'Guía borrada.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:50000'],
        ]);
    }
}
