<?php

use Illuminate\Support\Facades\File;

function projectDocsMarkdownFiles(): array
{
    return [
        base_path('README.md'),
        base_path('docs/README.md'),
        ...glob(base_path('docs/proyecto/*.md')),
    ];
}

function markdownWithoutWhitespaceNoise(string $text): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $text));
}

test('todos los enlaces internos de la documentación del proyecto existen', function () {
    $missing = [];

    foreach (projectDocsMarkdownFiles() as $file) {
        preg_match_all('/\[[^\]]*\]\(([^)\s]+)(?:\s+"[^"]*")?\)/u', File::get($file), $matches);
        $directory = dirname($file);

        foreach ($matches[1] as $url) {
            if (preg_match('#^(https?:|mailto:|tel:|//|\#)#i', $url)) {
                continue;
            }

            $path = rawurldecode(preg_split('/[?#]/', $url)[0]);

            if ($path === '') {
                continue;
            }

            $target = str_starts_with($path, '/')
                ? base_path(ltrim($path, '/'))
                : $directory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);

            if (! file_exists($target)) {
                $missing[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' -> '.$url;
            }
        }
    }

    expect($missing)->toBe([]);
});

test('la ayuda y los textos solo nombran pestañas que existen en la ficha del coche', function () {
    $tabs = ['Resumen', 'Historial', 'Avisos e ITV', 'Compartir'];
    $files = [
        resource_path('js/Pages/Help/Index.vue'),
        resource_path('js/Components/MaintenancePlan.vue'),
        resource_path('js/Components/UpcomingAlerts.vue'),
        base_path('docs/proyecto/MANUAL.md'),
    ];

    $mentions = 0;
    $wrong = [];

    foreach ($files as $file) {
        preg_match_all('/pestaña\s+(?:«([^»]+)»|([^\s«,.;:]+(?:\s+e\s+[^\s«,.;:]+)?))/iu', File::get($file), $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $mentions++;
            $name = trim(($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? ''));

            if (! in_array($name, $tabs, true)) {
                $wrong[] = basename($file).' -> '.$name;
            }
        }
    }

    expect($mentions)->toBeGreaterThan(0)
        ->and($wrong)->toBe([]);
});

test('la página de Ayuda muestra el manual y las 10 preguntas de docs/proyecto', function () {
    $this->get(route('help.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Help/Index'));

    $vue = markdownWithoutWhitespaceNoise(File::get(resource_path('js/Pages/Help/Index.vue')));
    $manual = File::get(base_path('docs/proyecto/MANUAL.md'));
    $questions = File::get(base_path('docs/proyecto/PREGUNTAS.md'));

    preg_match_all('/^## (.+)$/mu', $manual, $sections);
    expect($sections[1])->not->toBeEmpty();

    foreach ($sections[1] as $section) {
        expect($vue)->toContain(markdownWithoutWhitespaceNoise($section));
    }

    preg_match_all('/^### (.+)\n\n(.+)$/mu', $questions, $faqs, PREG_SET_ORDER);
    expect($faqs)->toHaveCount(10);

    foreach ($faqs as [$whole, $question, $answer]) {
        expect($vue)->toContain(markdownWithoutWhitespaceNoise($question))
            ->and($vue)->toContain(markdownWithoutWhitespaceNoise($answer));
    }
});
