<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ScraperAPIService
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.scraperapi.api_key', env('SCRAPERAPI_API_KEY', ''));
        $this->baseUrl = 'https://api.scraperapi.com';
    }

    /**
     * Scrape a URL using ScraperAPI
     */
    public function scrape(string $url, array $options = []): string
    {
        if (empty($this->apiKey)) {
            Log::warning('ScraperAPI key not configured, falling back to direct request');
            return $this->fallbackRequest($url);
        }

        try {
            $defaultOptions = [
                'api_key' => $this->apiKey,
                'url' => $url,
                'render_js' => false,
                'keep_headers' => true,
                'device_type' => 'desktop',
                'session_number' => null,
                'country_code' => 'es',
            ];

            $options = array_merge($defaultOptions, $options);

            $response = Http::timeout(30)->get($this->baseUrl, $options);

            if ($response->successful()) {
                return $response->body();
            }

            // If ScraperAPI fails, fallback to direct request
            Log::warning('ScraperAPI request failed, falling back to direct request', [
                'status' => $response->status(),
                'url' => $url
            ]);

            return $this->fallbackRequest($url);

        } catch (\Exception $e) {
            Log::error('ScraperAPI exception, falling back to direct request', [
                'error' => $e->getMessage(),
                'url' => $url
            ]);

            return $this->fallbackRequest($url);
        }
    }

    /**
     * Scrape with JavaScript rendering
     */
    public function scrapeWithJS(string $url): string
    {
        return $this->scrape($url, [
            'render_js' => true,
        ]);
    }

    /**
     * Scrape with geolocation (country-specific content)
     */
    public function scrapeFromCountry(string $url, string $countryCode = 'es'): string
    {
        return $this->scrape($url, [
            'country_code' => $countryCode,
        ]);
    }

    /**
     * Scrape with proxy rotation
     */
    public function scrapeWithProxy(string $url): string
    {
        return $this->scrape($url, [
            'session_number' => rand(1, 100),
        ]);
    }

    /**
     * Batch scraping for multiple URLs
     */
    public function scrapeBatch(array $urls): array
    {
        $results = [];
        foreach ($urls as $url) {
            try {
                $html = $this->scrape($url);
                $results[$url] = [
                    'success' => true,
                    'html' => $html,
                    'error' => null,
                ];
            } catch (\Exception $e) {
                $results[$url] = [
                    'success' => false,
                    'html' => null,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Fallback direct request when ScraperAPI is not available
     */
    private function fallbackRequest(string $url): string
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                    'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
                    'Accept-Encoding' => 'gzip, deflate',
                    'Connection' => 'keep-alive',
                ])
                ->get($url);

            if ($response->successful()) {
                return $response->body();
            }

            throw new \Exception("HTTP {$response->status()}: {$response->body()}");
        } catch (\Exception $e) {
            Log::error('Direct request fallback failed', [
                'url' => $url,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if ScraperAPI is configured and available
     */
    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Get account information (credits, etc.)
     */
    public function getAccountInfo(): ?array
    {
        if (!$this->isAvailable()) {
            return null;
        }

        try {
            $response = Http::get($this->baseUrl, [
                'api_key' => $this->apiKey,
            ]);

            if ($response->successful()) {
                return json_decode($response->body(), true);
            }
        } catch (\Exception $e) {
            Log::error('Failed to get ScraperAPI account info', [
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }
}
