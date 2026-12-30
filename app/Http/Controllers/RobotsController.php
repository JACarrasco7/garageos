<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class RobotsController extends Controller
{
    private const PRIVATE_PATHS = [
        '/admin',
        '/api/',
        '/dashboard',
        '/profile',
        '/settings',
        '/vehicles',
        '/maintenance',
        '/documents',
        '/alerts',
        '/expenses',
        '/my-workshop',
        '/quotes',
        '/workshops/search',
        '/club',
        '/comunidad',
        '/perfil',
        '/contact',
        '/subscription',
        '/marketplace',
        '/messaging',
        '/trips/new',
        '/trips/routes/new',
        '/trips/meetups',
        '/providers/create',
        '/listings',
        '/stripe',
        '/payments',
        '/billing',
        '/invitations',
        '/transfers',
        '/shared',
        '/public',
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/verify-email',
        '/confirm-password',
    ];

    public function __invoke(): Response
    {
        $lines = ['User-agent: *', 'Allow: /'];

        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = "Disallow: {$path}";
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
