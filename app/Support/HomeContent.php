<?php

namespace App\Support;

/**
 * Textos y datos de la portada, en un solo sitio para que la pantalla y el HTML inicial digan lo mismo.
 */
final class HomeContent
{
    public const HEADLINE = 'El historial de tu coche, listo para enseñar.';

    public const PRIVACY = 'Tus datos son privados: el historial solo lo ves tú y quien tú elijas con un enlace; no se publica ni se vende.';

    /** @return array<int, array{date: string, km: int, title: string}> */
    public static function example(): array
    {
        return [
            ['date' => '2026-03-14', 'km' => 118400, 'title' => 'Correa de distribución y bomba de agua'],
            ['date' => '2025-10-02', 'km' => 109700, 'title' => 'Aceite 5W-30 y filtros'],
            ['date' => '2025-01-20', 'km' => 101250, 'title' => 'Discos y pastillas delanteras'],
        ];
    }

    /** @return array<int, array{key: string, title: string, text: string}> */
    public static function steps(): array
    {
        return [
            ['key' => 'vehicle', 'title' => 'Añade tu coche', 'text' => 'Marca, modelo, año, combustible, kilómetros y matrícula. Menos de un minuto.'],
            ['key' => 'maintenance', 'title' => 'Apunta cada trabajo', 'text' => 'Revisiones, reparaciones e ITV con su factura y sus kilómetros.'],
            ['key' => 'share', 'title' => 'Enseña el historial', 'text' => 'Cuando lo vendas, comparte un enlace o el QR en el anuncio.'],
        ];
    }

    /** @return array<int, array{key: string, title: string, text: string}> */
    public static function features(): array
    {
        return [
            ['key' => 'alerts', 'title' => 'Te avisa a tiempo', 'text' => 'ITV, seguro y aceite, por fecha o por kilómetros.'],
            ['key' => 'documents', 'title' => 'Todo en su sitio', 'text' => 'Facturas e ITV guardadas en privado, junto a cada trabajo.'],
            ['key' => 'km', 'title' => 'Kilómetros que cuadran', 'text' => 'Cada lectura se comprueba con las demás y se ve en una gráfica.'],
            ['key' => 'cost', 'title' => 'Lo que cuesta de verdad', 'text' => 'Gastos por año, coste por kilómetro y consumo real.'],
        ];
    }

    /** @return array<int, array{question: string, answer: string}> */
    public static function faqs(): array
    {
        return [
            [
                'question' => '¿Es gratis?',
                'answer' => 'Puedes empezar gratis: el plan gratuito permite llevar hasta 3 coches con su historial. Los planes de pago añaden funciones como leer facturas con IA, informes en PDF o anuncios en el mercado.',
            ],
            [
                'question' => '¿Qué datos hacen falta para añadir mi coche?',
                'answer' => 'Solo seis: matrícula, marca, modelo, año, combustible y kilómetros. El resto (versión, potencia, color, fechas) es opcional y lo puedes completar cuando quieras.',
            ],
            [
                'question' => '¿Qué ve el comprador si comparto el historial?',
                'answer' => 'Solo lo que tú actives: la ficha del coche y, si lo activas, el historial de trabajos. La matrícula completa, el bastidor, los gastos o los documentos solo salen si los marcas en el enlace. Nunca ve tu nombre ni tu correo.',
            ],
            [
                'question' => '¿Puedo guardar las facturas y la ITV?',
                'answer' => 'Sí. Puedes subir facturas, ITV y otros documentos y guardarlos junto a cada trabajo. Se guardan en privado y solo se enseñan si compartes el enlace con permiso para facturas o documentos.',
            ],
            [
                'question' => '¿Los talleres confirman los trabajos?',
                'answer' => 'Sí. Los talleres del directorio pueden confirmar en tu historial los trabajos que les has apuntado; esos trabajos aparecen como «Confirmado por» el taller. Las opiniones de los talleres las escriben clientes con cuenta.',
            ],
            [
                'question' => '¿Me avisa cuando toca la ITV o el cambio de aceite?',
                'answer' => 'Sí. Puedes poner avisos de ITV, seguro y aceite por fecha o por kilómetros y te avisamos cuando se acercan. También puedes apuntar cualquier otro trabajo con su próxima fecha.',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function toProps(): array
    {
        return [
            'headline' => self::HEADLINE,
            'privacy' => self::PRIVACY,
            'example' => self::example(),
            'steps' => self::steps(),
            'features' => self::features(),
            'faqs' => self::faqs(),
        ];
    }

    /** @return array<string, mixed> */
    public static function faqSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect(self::faqs())->map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function websiteSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'GarageOS',
            'url' => url('/'),
            'inLanguage' => 'es-ES',
        ];
    }
}
