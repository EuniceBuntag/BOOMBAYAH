<?php
/**
 * File: adapters/weather/WeatherProviderInterface.php
 * DESIGN PATTERN: Adapter. Weather is an operational ADVISORY only (per the
 * proposal) - never the sole basis for fishing, safety or emergency decisions.
 */
declare(strict_types=1);

interface WeatherProviderInterface
{
    public function name(): string;

    /**
     * Current weather for a coordinate, or null when it cannot be retrieved.
     * Implementations must never invent weather values.
     *
     * @return array{summary:string, condition?:string, temp_c:float, wind_kph:float,
     *               advisory:?string, warnings?:array<int,string>, stale?:bool,
     *               fetched_at?:string}|null  null = unavailable
     */
    public function current(float $lat, float $lng): ?array;

    /**
     * Machine-readable reason for the last failed fetch
     * (invalid-key | rate-limited | service-error | unreachable | invalid-response),
     * or null after a successful response / fresh cache hit.
     */
    public function lastError(): ?string;
}
