<?php
/**
 * File: adapters/weather/UnconfiguredWeatherAdapter.php
 * Used when no OPENWEATHER_API_KEY is set. Returns null so the UI shows
 * "Weather advisory not configured" instead of invented weather data.
 */
declare(strict_types=1);

final class UnconfiguredWeatherAdapter implements WeatherProviderInterface
{
    public function name(): string
    {
        return 'not-configured';
    }

    public function current(float $lat, float $lng): ?array
    {
        return null;
    }

    public function lastError(): ?string
    {
        return null;
    }
}
