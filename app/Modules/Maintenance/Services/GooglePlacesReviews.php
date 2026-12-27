<?php

namespace App\Modules\Maintenance\Services;

use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reseñas de Google Places API (New).
 *
 * Condiciones de Google: del sitio solo se guarda su place_id. Las reseñas se
 * piden bajo demanda y nunca se guardan ni se cachean.
 */
class GooglePlacesReviews
{
    private const BASE_URL = 'https://places.googleapis.com/v1';

    private const TIMEOUT_SECONDS = 8;

    private const MAX_REVIEWS = 5;

    private const MAX_SEARCH_RESULTS = 5;

    private const MAX_DISTANCE_METERS = 150;

    private const MIN_CONTAINED_NAME_LENGTH = 4;

    private const NAME_SIMILARITY_MIN_PERCENT = 70;

    private const EARTH_RADIUS_METERS = 6371000.0;

    private const TEXT_SEARCH_FIELD_MASK = 'places.id,places.displayName,places.location';

    private const DETAILS_FIELD_MASK = 'rating,userRatingCount,reviews,googleMapsUri';

    private const DAILY_COUNTER_PREFIX = 'google-places:daily-calls:';

    public function configured(): bool
    {
        return filled(config('services.google_places.api_key'));
    }

    public function reviewsFor(Workshop $workshop): array
    {
        if (! $this->configured()) {
            return ['status' => 'unavailable'];
        }

        try {
            $placeId = $workshop->google_place_id ?: $this->findPlaceId($workshop);

            if ($placeId === null) {
                return ['status' => 'not_found'];
            }

            if ($workshop->google_place_id !== $placeId) {
                $workshop->forceFill(['google_place_id' => $placeId])->save();
            }

            return ['status' => 'ok', ...$this->present($this->details($placeId))];
        } catch (GooglePlacesLimitReached) {
            return ['status' => 'limit_reached'];
        } catch (ConnectionException|RequestException) {
            return ['status' => 'error'];
        }
    }

    private function findPlaceId(Workshop $workshop): ?string
    {
        if ($workshop->lat === null || $workshop->lng === null) {
            return null;
        }

        $lat = (float) $workshop->lat;
        $lng = (float) $workshop->lng;
        $query = trim(implode(' ', array_filter([$workshop->name, $workshop->city, $workshop->province])));

        if ($query === '') {
            return null;
        }

        $this->spendDailyCall();
        $response = $this->client(self::TEXT_SEARCH_FIELD_MASK)->post(self::BASE_URL.'/places:searchText', [
            'textQuery' => $query,
            'locationBias' => [
                'circle' => [
                    'center' => ['latitude' => $lat, 'longitude' => $lng],
                    'radius' => self::MAX_DISTANCE_METERS,
                ],
            ],
            'maxResultCount' => self::MAX_SEARCH_RESULTS,
        ]);

        foreach ((array) $response->throw()->json('places', []) as $place) {
            if (is_array($place) && $this->placeMatches($workshop, $place, $lat, $lng)) {
                return $place['id'];
            }
        }

        return null;
    }

    private function details(string $placeId): array
    {
        $this->spendDailyCall();
        $response = $this->client(self::DETAILS_FIELD_MASK)
            ->get(self::BASE_URL.'/places/'.rawurlencode($placeId));

        return (array) $response->throw()->json();
    }

    private function client(string $fieldMask): PendingRequest
    {
        return Http::withHeaders([
            'X-Goog-Api-Key' => (string) config('services.google_places.api_key'),
            'X-Goog-FieldMask' => $fieldMask,
        ])->timeout(self::TIMEOUT_SECONDS)->acceptJson();
    }

    private function spendDailyCall(): void
    {
        $key = self::DAILY_COUNTER_PREFIX.now()->toDateString();
        Cache::add($key, 0, now()->endOfDay()->addMinute());
        $calls = (int) Cache::increment($key);

        if ($calls > (int) config('services.google_places.daily_limit')) {
            Cache::decrement($key);

            throw new GooglePlacesLimitReached();
        }
    }

    private function placeMatches(Workshop $workshop, array $place, float $lat, float $lng): bool
    {
        $id = $place['id'] ?? null;
        $name = $place['displayName']['text'] ?? null;
        $location = $place['location'] ?? null;

        if (! is_string($id) || $id === '' || ! is_string($name) || ! is_array($location)) {
            return false;
        }

        $placeLat = $location['latitude'] ?? null;
        $placeLng = $location['longitude'] ?? null;

        if (! is_numeric($placeLat) || ! is_numeric($placeLng)) {
            return false;
        }

        return $this->distanceMeters($lat, $lng, (float) $placeLat, (float) $placeLng) <= self::MAX_DISTANCE_METERS
            && $this->namesMatch((string) $workshop->name, $name);
    }

    private function distanceMeters(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);
        $angle = 2 * asin(sqrt(
            sin($latDelta / 2) ** 2 + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2
        ));

        return self::EARTH_RADIUS_METERS * $angle;
    }

    private function namesMatch(string $ours, string $theirs): bool
    {
        $a = $this->normalizeName($ours);
        $b = $this->normalizeName($theirs);

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        $shorter = mb_strlen($a) <= mb_strlen($b) ? $a : $b;
        $longer = $shorter === $a ? $b : $a;

        if (mb_strlen($shorter) >= self::MIN_CONTAINED_NAME_LENGTH && str_contains($longer, $shorter)) {
            return true;
        }

        similar_text($a, $b, $percent);

        return $percent >= self::NAME_SIMILARITY_MIN_PERCENT;
    }

    private function normalizeName(string $name): string
    {
        $ascii = Str::ascii(mb_strtolower($name));
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $ascii);

        return trim((string) $clean);
    }

    private function present(array $details): array
    {
        $reviews = is_array($details['reviews'] ?? null) ? $details['reviews'] : [];
        $reviews = array_values(array_filter(
            $reviews,
            fn ($review) => is_array($review) && is_string($review['authorAttribution']['displayName'] ?? null),
        ));
        $placeUri = is_string($details['googleMapsUri'] ?? null) ? $details['googleMapsUri'] : null;

        return [
            'source' => 'Google Maps',
            'ordered_by' => 'relevance',
            'rating' => isset($details['rating']) ? (float) $details['rating'] : null,
            'user_rating_count' => isset($details['userRatingCount']) ? (int) $details['userRatingCount'] : null,
            'google_maps_uri' => $placeUri,
            'reviews' => array_map(fn (array $review) => [
                'author' => [
                    'name' => $review['authorAttribution']['displayName'],
                    'photo_url' => $review['authorAttribution']['photoUri'] ?? null,
                    'profile_url' => $review['authorAttribution']['uri'] ?? null,
                ],
                'rating' => isset($review['rating']) ? (float) $review['rating'] : null,
                'relative_date' => $review['relativePublishTimeDescription'] ?? null,
                'text' => $review['text']['text'] ?? $review['originalText']['text'] ?? null,
                'url' => $review['googleMapsUri'] ?? $placeUri,
            ], array_slice($reviews, 0, self::MAX_REVIEWS)),
        ];
    }
}
