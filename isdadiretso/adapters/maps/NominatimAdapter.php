<?php
/**
 * File: adapters/maps/NominatimAdapter.php
 * Adapter for OpenStreetMap Nominatim geocoding (free, needs internet).
 * This is the proposal's stated alternative to Google Maps (OSM + Leaflet).
 * Falls back to the offline gazetteer if the service cannot be reached.
 * Usage policy: max 1 request/second and a valid contact e-mail.
 */
declare(strict_types=1);

final class NominatimAdapter extends OfflineGazetteerAdapter
{
    public function name(): string
    {
        return 'nominatim';
    }

    public function isSimulated(): bool
    {
        return false;
    }

    public function geocode(string $address): ?array
    {
        $q = http_build_query([
            'format' => 'json', 'limit' => 1, 'countrycodes' => 'ph', 'q' => $address,
            'email' => Env::get('NOMINATIM_EMAIL', ''),
        ]);
        try {
            $res = HttpClient::request('GET', 'https://nominatim.openstreetmap.org/search?' . $q, ['Accept: application/json'], null, 6);
            $hit = $res['json'][0] ?? null;
            if ($res['status'] === 200 && $hit) {
                return ['lat' => (float) $hit['lat'], 'lng' => (float) $hit['lon'], 'label' => (string) $hit['display_name']];
            }
        } catch (Throwable $e) {
            error_log('Nominatim unavailable: ' . $e->getMessage());
        }
        return parent::geocode($address); // offline fallback
    }
}
