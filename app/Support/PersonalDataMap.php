<?php

namespace App\Support;

/**
 * Tablas con datos personales (columna user_id) y qué se hace con ellas al exportar o borrar la cuenta.
 * Si aparece una tabla nueva con user_id, el test de privacidad falla hasta que se trate aquí.
 */
final class PersonalDataMap
{
    public const TREATED = [
        'activity_logs' => 'borrado',
        'ai_chat_messages' => 'borrado',
        'club_car_likes' => 'borrado por cascada del coche o del usuario',
        'club_cars' => 'borrado por cascada del coche o del usuario',
        'comments' => 'borrado',
        'contacts' => 'borrado y exportado',
        'content_reports' => 'anonimizado (moderación del foro)',
        'favorites' => 'borrado',
        'forum_photos' => 'borrado con fichero',
        'forum_replies' => 'anonimizado y exportado',
        'forum_reply_helpful_votes' => 'borrado',
        'forum_topic_follows' => 'borrado',
        'forum_topics' => 'anonimizado y exportado',
        'garages' => 'borrado con coches y ficheros',
        'idempotency_records' => 'borrado',
        'import_calculations' => 'borrado',
        'listings' => 'borrado por cascada del usuario',
        'maintenance_entries' => 'borrado con ficheros',
        'marketplace_favorites' => 'borrado',
        'marketplace_listings' => 'borrado por cascada del usuario',
        'meetup_attendees' => 'borrado',
        'meetup_waitlist' => 'borrado',
        'meetups' => 'borrado con fotos',
        'notifications' => 'borrado',
        'password_reset_tokens' => 'framework (caduca solo)',
        'payment_intents' => 'conservado por obligación legal y fiscal',
        'provider_availability' => 'horarios del taller; sin user_id, se quedan con el taller anónimo',
        'provider_reviews' => 'borrado',
        'provider_services' => 'servicios del taller; sin user_id, se quedan con el taller anónimo',
        'providers' => 'perfil del taller pasa a anónimo',
        'push_deliveries' => 'borrado por cascada del aviso',
        'push_subscriptions' => 'borrado con la cuenta y exportado',
        'search_alerts' => 'borrado',
        'sessions' => 'framework (se borra al cerrar sesión)',
        'stripe_accounts' => 'conservado por obligación legal y fiscal',
        'subscriptions' => 'borrado',
        'trip_route_marks' => 'borrado',
        'trip_routes' => 'borrado con fotos',
        'user_blocks' => 'borrado en los dos sentidos',
        'users' => 'borrado',
        'vehicle_import_offers' => 'borrado por cascada de la importación',
        'vehicle_import_ratings' => 'borrado por cascada de la importación',
        'vehicle_import_requests' => 'borrado por cascada del usuario',
        'vehicle_imports' => 'borrado con ficheros',
        'vehicle_members' => 'borrado',
        'vehicle_transfers' => 'borrado',
        'workshop_claims' => 'borrado',
        'workshop_quotes' => 'borrado',
        'workshop_reviews' => 'borrado',
        'workshops' => 'perfil del taller pasa a anónimo',
    ];
}
