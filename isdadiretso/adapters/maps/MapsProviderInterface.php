<?php
/**
 * File: adapters/maps/MapsProviderInterface.php
 *
 * DESIGN PATTERN: Adapter (structural)
 * Common interface for location services. The delivery-fee strategy calls
 * geocode() and distanceKm() without knowing whether Google Maps,
 * OpenStreetMap/Nominatim or the offline demo gazetteer is behind it.
 */
declare(strict_types=1);

interface MapsProviderInterface
{
    public function name(): string;

    public function isSimulated(): bool;

    /** @return array{lat:float, lng:float, label:string}|null */
    public function geocode(string $address): ?array;

    /** Estimated road distance in kilometres. */
    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float;
}
