<?php

namespace App\Http\Controllers;

use App\Support\Sitemap;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        return response()->view('sitemap', ['urls' => Sitemap::urls()])
            ->header('Content-Type', 'application/xml');
    }
}
