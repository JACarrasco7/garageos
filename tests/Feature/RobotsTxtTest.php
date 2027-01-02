<?php

use App\Support\RobotsTxt;
use Illuminate\Support\Facades\File;

function exportRobotsToTemp(): string
{
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'garageos-robots-'.uniqid().DIRECTORY_SEPARATOR.'robots.txt';

    test()->artisan('robots:export', ['--path' => $path])->assertExitCode(0);

    return $path;
}

test('el robots.txt físico y el controlador no se contradicen', function () {
    $path = exportRobotsToTemp();
    $file = File::get($path);
    File::deleteDirectory(dirname($path));

    $controller = $this->get('/robots.txt')->assertOk()->getContent();

    $withoutSitemap = fn (string $text): array => array_values(array_filter(
        explode("\n", $text),
        fn (string $line) => ! str_starts_with($line, 'Sitemap:'),
    ));

    expect($withoutSitemap($file))->toBe($withoutSitemap($controller))
        ->and($controller)->toContain('Sitemap: '.url('/sitemap.xml'))
        ->and($file)->toContain('Sitemap: '.url('/sitemap.xml'))
        ->and($controller)->toContain('Disallow: /admin')
        ->and($controller)->toBe(RobotsTxt::content(url('/sitemap.xml')));
});

test('el comando robots:export genera el fichero con la dirección de APP_URL', function () {
    config(['app.url' => 'https://garaje-os.on-forge.com']);

    $path = exportRobotsToTemp();
    $content = File::get($path);
    File::deleteDirectory(dirname($path));

    expect($content)
        ->toStartWith("User-agent: *\n")
        ->toContain('Disallow: /admin')
        ->toContain('Sitemap: https://garaje-os.on-forge.com/sitemap.xml')
        ->toBe(RobotsTxt::content('https://garaje-os.on-forge.com/sitemap.xml'));
});
