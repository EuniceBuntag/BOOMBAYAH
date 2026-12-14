<?php
/**
 * File: adapters/maps/GoogleMapsAdapter.php
 * Adapter for the Google Maps Geocoding API (needs GOOGLE_MAPS_KEY in .env
 * and an enabled billing account). Used when Settings maps_provider = google.
 * Distance uses the inherited Haversine estimate to avoid extra paid calls.
 */
declare(strict_types=1);

final class GoogleMapsAdapter extends OfflineGazetteerAdapter
{
    public function __construct(private string $apiKey)
    {
    }

    public function name(): string
    {
        return 'google';
    }

    public function isSimulated(): bool
    {
        return false;
    }

    public function geocode(string $address): ?array
    {
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address' => $address, 'region' => 'ph', 'key' => $this->apiKey,
        ]);
        try {
            $res = HttpClient::request('GET', $url);
            $hit = $res['json']['results'][0] ?? null;
            if ($hit) {
                return [
                    'lat' => (float) $hit['geometry']['location']['lat'],
                    'lng' => (float) $hit['geometry']['location']['lng'],
                    'label' => (string) $hit['formatted_address'],
                ];
            }
        } catch (Throwable $e) {
            error_log('Google geocoding unavailable: ' . $e->getMessage());
        }
        return parent::geocode($address);
    }
}
