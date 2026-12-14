<?php
/**
 * File: adapters/weather/OpenWeatherAdapter.php
 * Current-weather adapter for OpenWeather (needs OPENWEATHER_API_KEY).
 *
 * - Results are cached per coordinate for 30 minutes to respect free-tier limits.
 * - If OpenWeather is unreachable, a stale cache entry (up to 6 hours old) is
 *   returned and clearly flagged as stale; no weather value is ever invented.
 * - The API key is only used server-side. It is never written to logs or output.
 */
declare(strict_types=1);

final class OpenWeatherAdapter implements WeatherProviderInterface
{
    private const CACHE_TTL = 1800;      // 30 minutes (per requirements)
    private const STALE_TTL = 21600;     // 6 hours maximum fallback
    private const ENDPOINT  = 'https://api.openweathermap.org/data/2.5/weather';

    private ?string $lastError = null;

    public function __construct(private string $apiKey)
    {
    }

    public function name(): string
    {
        return 'openweather';
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public function current(float $lat, float $lng): ?array
    {
        $this->lastError = null;
        $cache = $this->cachePath($lat, $lng);

        $fresh = $this->readCache($cache, self::CACHE_TTL);
        if ($fresh !== null) {
            return $fresh;
        }

        $url = self::ENDPOINT . '?' . http_build_query([
            'lat' => $lat, 'lon' => $lng, 'units' => 'metric', 'appid' => $this->apiKey,
        ]);

        try {
            $res = HttpClient::request('GET', $url, ['Accept: application/json'], null, 6);
            $status = (int) $res['status'];
            if ($status === 401 || $status === 403) {
                $this->lastError = 'invalid-key';
                return $this->readStale($cache);
            }
            if ($status === 429) {
                $this->lastError = 'rate-limited';
                return $this->readStale($cache);
            }
            if ($status !== 200 || !is_array($res['json'])) {
                $this->lastError = 'service-error';
                return $this->readStale($cache);
            }
            $data = $this->normalize($res['json'], $lat, $lng);
            if ($data === null) {
                $this->lastError = 'invalid-response';
                return $this->readStale($cache);
            }
            $this->writeCache($cache, $data);
            return $data;
        } catch (Throwable $e) {
            // Never log the request URL: it contains the API key.
            error_log('OpenWeather unavailable: ' . $e->getMessage());
            $this->lastError = 'unreachable';
            return $this->readStale($cache);
        }
    }

    /** @return array<string,mixed>|null */
    private function normalize(array $json, float $lat, float $lng): ?array
    {
        if (!isset($json['main']['temp'], $json['weather'][0]['id'], $json['wind']['speed'])) {
            return null;
        }
        $tempC = round((float) $json['main']['temp'], 1);
        $windKph = round(((float) $json['wind']['speed']) * 3.6, 1);
        $id = (int) $json['weather'][0]['id'];
        $condition = (string) ($json['weather'][0]['main'] ?? 'Unknown');
        $description = (string) ($json['weather'][0]['description'] ?? '');
        $rain1h = (float) ($json['rain']['1h'] ?? 0);

        $warnings = [];
        if ($id >= 200 && $id < 300) {
            $warnings[] = 'Thunderstorms are reported in the service area. Postpone sea trips and expect delivery delays.';
        } elseif ($id >= 300 && $id < 400) {
            $warnings[] = 'Drizzle / light rain is reported. Sea conditions may become slippery near landing areas.';
        } elseif ($id >= 500 && $id < 600) {
            if (in_array($id, [502, 503, 504, 522], true) || $rain1h >= 10) {
                $warnings[] = 'Heavy rainfall is reported. Flooding on coastal roads may delay pickups and deliveries.';
            } else {
                $warnings[] = 'Rain is reported in the service area. Allow extra travel and delivery time.';
            }
        }

        if ($windKph >= 62) {
            $warnings[] = 'Very strong winds (typhoon-force) are reported. Small boats should not go out.';
        } elseif ($windKph >= 39) {
            $warnings[] = 'Strong winds are reported. Small fishing boats should stay ashore and deliveries may be delayed.';
        } elseif ($windKph >= 25) {
            $warnings[] = 'Gusty winds are reported. Sea conditions may be rough for small vessels.';
        }
        if ($tempC >= 37) {
            $warnings[] = 'Very high heat is reported. Keep the catch chilled and avoid prolonged sun exposure.';
        }

        $warnings = array_values(array_unique($warnings));
        $advisory = $warnings
            ? implode(' ', $warnings) . ' This advisory is informational only and is not an official emergency warning.'
            : 'No significant weather warnings for the service area right now. This advisory is informational only and is not an official weather warning.';

        return [
            'provider'    => 'openweather',
            'summary'     => ucfirst($description !== '' ? $description : $condition),
            'condition'   => $condition,
            'temp_c'      => $tempC,
            'feels_c'     => round((float) ($json['main']['feels_like'] ?? $tempC), 1),
            'humidity'    => (int) ($json['main']['humidity'] ?? 0),
            'wind_kph'    => $windKph,
            'rain_1h_mm'  => $rain1h,
            'warnings'    => $warnings,
            'advisory'    => $advisory,
            'stale'       => false,
            'lat'         => $lat,
            'lng'         => $lng,
            'fetched_at'  => date('c'),
        ];
    }

    private function cachePath(float $lat, float $lng): string
    {
        return BASE_PATH . '/storage/weather-cache-' . md5(number_format($lat, 5, '.', '') . ',' . number_format($lng, 5, '.', '')) . '.json';
    }

    /** @return array<string,mixed>|null */
    private function readCache(string $file, int $maxAge): ?array
    {
        if (!is_file($file) || filemtime($file) <= time() - $maxAge) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }

    /** Last real observation, explicitly marked stale. */
    private function readStale(string $file): ?array
    {
        $data = $this->readCache($file, self::STALE_TTL);
        if ($data === null) {
            return null;
        }
        $data['stale'] = true;
        return $data;
    }

    private function writeCache(string $file, array $data): void
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}
