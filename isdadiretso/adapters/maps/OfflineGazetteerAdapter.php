<?php
/**
 * File: adapters/maps/OfflineGazetteerAdapter.php
 *
 * OFFLINE DEMO maps adapter - works with no internet and no API key.
 * Looks up a small built-in list of barangays/towns (APPROXIMATE coordinates
 * around Mati City, Davao Oriental) inside the typed address, and estimates
 * road distance as straight-line (Haversine) distance x 1.3.
 * Replace with GoogleMapsAdapter / NominatimAdapter for real geocoding.
 */
declare(strict_types=1);

class OfflineGazetteerAdapter implements MapsProviderInterface
{
    /** name => [lat, lng]  (approximate, for demonstration only) */
    public const PLACES = [
        'dahican'  => [6.9280, 126.2690],
        'matiao'   => [6.9440, 126.1930],
        'masao'    => [6.9020, 126.2280],
        'sainz'    => [6.9700, 126.2350],
        'badas'    => [6.9900, 126.2000],
        'bobon'    => [6.9400, 126.2400],
        'central'  => [6.9560, 126.2150],
        'poblacion' => [6.9560, 126.2150],
        'dawan'    => [6.9600, 126.2050],
        'tamisan'  => [6.9760, 126.2680],
        'lawigan'  => [6.8800, 126.1900],
        'guang-guang' => [6.9230, 126.2170],
        'buso'     => [6.8700, 126.1500],
        'cabuaya'  => [6.8600, 126.2300],
        'culian'   => [6.8900, 126.1700],
        'don enrique lopez'   => [6.9800, 126.1700],
        'don martin marundan' => [6.9200, 126.1800],
        'don salvador lopez'  => [6.9100, 126.1600],
        'langka'   => [6.9700, 126.1500],
        'libudon'  => [6.9300, 126.1600],
        'luban'    => [6.9000, 126.1400],
        'macambol' => [6.8500, 126.2700],
        'mamali'   => [6.9400, 126.1500],
        'mayo'     => [6.8800, 126.2800],
        'sanghay'  => [6.9200, 126.2500],
        'tagabakid' => [6.9900, 126.2500],
        'tagbinonga' => [6.9100, 126.2100],
        'taguibo'  => [6.9800, 126.2200],
        'mati'     => [6.9551, 126.2166],
        'lupon'    => [6.8980, 126.0110],
        'banaybanay' => [6.9640, 126.0120],
        'san isidro' => [6.8450, 126.0900],
        'tarragona'  => [7.0490, 126.4460],
    ];

    public function name(): string
    {
        return 'offline';
    }

    public function isSimulated(): bool
    {
        return true;
    }

    public function geocode(string $address): ?array
    {
        $haystack = mb_strtolower($address);
        $match = null;
        // Prefer a specific barangay; fall back to the city name "mati".
        foreach (self::PLACES as $place => $coords) {
            if ($place !== 'mati' && str_contains($haystack, $place)) {
                $match = [$place, $coords];
                break;
            }
        }
        if (!$match && str_contains($haystack, 'mati')) {
            $match = ['mati', self::PLACES['mati']];
        }
        if (!$match) {
            return null;
        }
        return ['lat' => $match[1][0], 'lng' => $match[1][1], 'label' => ucwords($match[0]) . ' (approximate)'];
    }

    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        return round(self::haversine($lat1, $lng1, $lat2, $lng2) * 1.3, 2);
    }

    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
