# IsdaDiretso – External Service Integration

All external services are reached **only from PHP** through adapters (`adapters/`), chosen by `factories/IntegrationFactory.php`. Keys live in `.env`; the choice of provider is in *Admin → Settings*. *Admin → Settings → Integration status* (and `GET v1/integrations/status`) shows which adapter is active and whether it is simulated.

| Service | Default (demo) adapter | Real adapter(s) | What is simulated | How to enable the real service |
|---|---|---|---|---|
| Payment | `SimulatedPaymentAdapter` – sandbox page `index.php?page=pay`, reference `SIM-…` | `PayMongoAdapter` (Checkout Sessions, test mode) | No money moves. Payment becomes *paid* only when the consumer clicks **Approve test payment**; *Decline* records *failed*. Refunds on cancellation are recorded as sandbox refunds. | Create a PayMongo account, copy the **test** secret key (`sk_test_…`) to `PAYMONGO_SECRET_KEY`, set `APP_URL`, choose *PayMongo* in Settings. On return, the system asks PayMongo for the real status (`fetchStatus`) — the return URL alone is never trusted. Refunds must be processed in the PayMongo dashboard (logged as `payment.refund_manual_required`). |
| Maps / geocoding | `OfflineGazetteerAdapter` – built-in list of Mati City barangays with **approximate** coordinates; distance = straight line × 1.3 | `NominatimAdapter` (OpenStreetMap), `GoogleMapsAdapter` | Coordinates are approximate demo values; road distance is estimated. | *Nominatim:* choose it in Settings and set `NOMINATIM_EMAIL` (usage policy: max 1 request/second). *Google:* enable the Geocoding API, put the key in `GOOGLE_MAPS_KEY`, choose Google. Both fall back to the offline list if the service is unreachable. |
| Map display | Leaflet + OpenStreetMap tiles (browser, needs internet) | — | Without internet a text fallback is shown; addresses still work. | No key needed. |
| E-mail | `LogChannelAdapter('email')` → `storage/logs/email.log` | `SendGridEmailAdapter` | Messages are written to the log, not sent. | Verify a sender in SendGrid, set `SENDGRID_API_KEY` and `MAIL_FROM`, choose SendGrid. |
| SMS | `LogChannelAdapter('sms')` → `storage/logs/sms.log` | `TwilioSmsAdapter` | Messages are written to the log, not sent. | Twilio trial account: set `TWILIO_SID`, `TWILIO_TOKEN`, `TWILIO_FROM`, choose Twilio. PH numbers `09…` are converted to `+639…`. Trial accounts only send to verified numbers. |
| Weather advisory | `UnconfiguredWeatherAdapter` (shows "not configured") | `OpenWeatherAdapter` (current weather, cached 30 min) | Nothing is invented: without a key the card says it is not configured. | Free OpenWeather key in `OPENWEATHER_API_KEY`. Advisory only — not an official weather or safety source (proposal §7.5). |

## Which messages go where

| Event | In-app | E-mail | SMS |
|---|---|---|---|
| Pre-order placed | consumer, seller | consumer | – |
| Confirmed / rejected / preparing / cancelled / completed | consumer (+ seller on cancel) | consumer | confirmed only |
| Ready for pickup / out for delivery | consumer | consumer | ✅ |
| Rider assigned | consumer, rider | consumer, rider | rider |
| Delivery failed | consumer, seller, admins | consumer | ✅ |
| Payment paid / failed | consumer (+ seller when paid) | consumer | – |
| Delivery/pickup reminder (day before and same day) | consumer | consumer | – |
| Seller application, product awaiting review, support request | admins | – | – |
| Announcement | chosen audience | – | – |

## Safety rules followed

- Keys only in `.env` (git-ignored); never sent to JavaScript, never logged, never shown in responses.
- cURL with TLS verification on, 4 s connect / 6–8 s total timeouts, non-2xx responses handled with a friendly message.
- External calls are made **after** the database transaction commits (deferred observer), so a slow provider never blocks orders.
- Simulated adapters are labelled in the UI ("SANDBOX", "Simulated") and in the documentation; the demo never claims a real payment, SMS or e-mail was sent.

## Adding a new provider (example: GCash via another gateway)

1. Create `adapters/payment/NewGatewayAdapter.php` implementing `PaymentGatewayInterface`.
2. Add one `if` in `IntegrationFactory::payment()` and a value in the Settings dropdown + `AdminService::updateSettings()` validation.
3. No change is needed in checkout, orders, observers or views.

## Integration status model

`GET api/index.php/v1/integrations/status` (add `?probe=1` to re-test weather) and
*Admin -> Settings -> Integration Status* use one shared status vocabulary:

| Status | Meaning |
|---|---|
| `CONFIGURED` | The selected real provider is enabled and its required credentials are present. |
| `SIMULATED` | A deliberately local/offline adapter is active. No external message, payment or lookup is real. |
| `NOT CONFIGURED` | A real provider is selected but its key/credentials are missing, so a fallback is in use. |
| `ERROR` | Credentials are present but the provider failed (invalid key, rate limit, outage, bad response). |

Each row also reports `provider`, `adapter`, `simulated`, `connection` (`simulated`,
`not-configured`, `not-tested`, `ok`, `error`), `checked_at`, `error` and, for weather,
the cached observation. `mode` is `sandbox` or `live` for payment. Credentials are never
included in the response. The UI refreshes the table server-side, so status labels are
correct without JavaScript; `?probe=1` forces a fresh weather check.

## Weather advisory behaviour

- The API key is read only on the server (`OPENWEATHER_API_KEY`) and is never exposed.
- Results are cached per rounded coordinate in `storage/weather-cache-<hash>.json` for
  30 minutes. `tests/reset_database.php` clears these files.
- If OpenWeather fails, the last cached observation (up to 6 hours old) may be shown and
  marked `stale`; the integration status is still `ERROR`, never fake "live" data.
- Error codes are mapped to friendly messages: `invalid-key`, `rate-limited`,
  `service-error`, `unreachable`, `invalid-response`.
- The card is informational only and repeats that it is **not an official weather or
  safety warning**. Without a key it displays `NOT CONFIGURED` instructions and no data.

## Delivery schedule validation

Delivery/pickup time slots are edited in *Admin -> Settings -> Operations Configuration*
and stored canonically as `HH:MM-HH:MM,HH:MM-HH:MM`. Saving rejects malformed slots,
end times that are not after start times, zero-length slots, duplicates and overlaps
(422 with a `time_slots` field error). Slots are sorted before storage; at most 12 are
allowed. Latitude/longitude accept up to six decimal places without losing precision.

## Announcements and audit trail

Admins can send an announcement to `all`, `customer`, `seller` or `delivery` from
*Admin -> Settings*. The response reports the number of recipients; the notification
center records the title/message for each recipient, and the page lists recent
announcement history. Every send is written to `audit_logs` as
`notification.announcement` with audience, recipient count and title. Settings changes
are logged as `admin.settings_updated` with the changed keys and from/to values.

## Testing the integration module

```bat
php tests\reset_database.php --no-orders
php tests\run_tests.php http://localhost/isdadiretso
```

TC-116 and TC-138 to TC-151 cover the status model, missing weather key/error handling,
time-slot validation and normalisation, coordinate precision, settings persistence,
role enforcement, targeted announcements, announcement audit logging and the settings page
rendering. Run behind Apache to exercise the `.htaccess` download-block check (TC-129);
the PHP built-in server ignores `.htaccess`, and the test then verifies the rules are present.

