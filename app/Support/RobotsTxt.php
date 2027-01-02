<?php

namespace App\Support;

final class RobotsTxt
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

    public static function content(?string $sitemapUrl = null): string
    {
        $lines = ['User-agent: *', 'Allow: /'];

        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = "Disallow: {$path}";
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.($sitemapUrl ?? url('/sitemap.xml'));

        return implode("\n", $lines)."\n";
    }

    public static function sitemapUrlFromAppUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/sitemap.xml';
    }

    public static function path(): string
    {
        return public_path('robots.txt');
    }
}
