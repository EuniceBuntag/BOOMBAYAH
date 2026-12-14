<?php
/**
 * File: controllers/api/IntegrationApiController.php
 * Server-side proxies for external services. API keys never reach the browser.
 */
declare(strict_types=1);

final class IntegrationApiController extends ApiController
{
    public function status(Request $r, array $p, ?array $u): never
    {
        $probe = (string) $r->query('probe', '') === '1';
        $this->ok(IntegrationFactory::status($probe));
    }

    public function geocode(Request $r, array $p, ?array $u): never
    {
        $address = (string) $r->query('address', '');
        if (mb_strlen($address) < 3 || mb_strlen($address) > 300) {
            throw HttpException::validation(['address' => 'Enter an address between 3 and 300 characters.']);
        }
        $maps = IntegrationFactory::maps();
        $hit = $maps->geocode($address);
        if (!$hit) {
            throw HttpException::notFound('Address not found. Include your barangay and city, or pin the location on the map.');
        }
        $this->ok($hit + ['provider' => $maps->name(), 'simulated' => $maps->isSimulated()]);
    }

    public function weather(Request $r, array $p, ?array $u): never
    {
        $w = IntegrationFactory::weather();
        $data = $w->current(Settings::float('weather_lat', 6.9551), Settings::float('weather_lng', 126.2166));
        $error = $w->lastError();
        $status = 'configured';
        $message = 'Weather advisory (informational only; not an official emergency warning).';
        if ($w->name() === 'not-configured' || $w instanceof UnconfiguredWeatherAdapter) {
            $status = 'not_configured';
            $message = 'Weather advisory is not configured. Add OPENWEATHER_API_KEY to .env.';
        } elseif ($error !== null) {
            $status = 'error';
            $message = 'Weather advisory is temporarily unavailable.';
        }
        $this->ok([
            'provider'      => $w->name(),
            'area'          => Settings::get('service_area_name'),
            'weather'       => $data,
            'status'        => $status,
            'error'         => $error,
            'informational' => true,
        ], $message);
    }
}
