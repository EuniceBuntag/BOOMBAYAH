# IsdaDiretso – API Guide

The full list of all 70 endpoints with access rules and example bodies is in **[API_ENDPOINTS.md](API_ENDPOINTS.md)** (generated from `config/api_routes.php`). A ready-to-use Postman collection is in `docs/postman/`.

## Base URL and versioning

```
http://localhost/isdadiretso/api/index.php/v1/<resource>
http://localhost/isdadiretso/api/v1/<resource>        (same, with Apache mod_rewrite)
```

## Authentication

| Client | How | CSRF |
|---|---|---|
| The website (browser) | PHP session cookie `ISDADIRETSO_SID` after `POST v1/auth/login` | Required for POST/PATCH/DELETE: header `X-CSRF-Token` (value from `<meta name="csrf-token">`) |
| Postman / external apps | `POST v1/auth/token` with e-mail + password → `Authorization: Bearer <64-hex token>` | Not needed (no cookies are used) |

Tokens expire after 30 days, are stored only as SHA-256 hashes, can be listed/created/revoked at `v1/auth/api-tokens` or on the Profile page, and `POST v1/auth/logout` with a bearer token revokes that token.

## Response format

```json
// 200 / 201
{ "success": true, "message": "Order is now Confirmed.", "data": { "id": 12, "order_number": "ISD-2026-0012", "status": "seller_confirmed", "...": "..." } }

// 422 validation
{ "success": false, "message": "Please correct the highlighted fields.", "errors": { "quantity": "Only 3 kg left for Dec 14, 2026." } }

// 403 role / ownership / CSRF
{ "success": false, "message": "Your role (Consumer) cannot use this endpoint." }
```

| Code | Meaning |
|---|---|
| 200 / 201 | OK / created |
| 400 | Body is not valid JSON |
| 401 | Not logged in, or invalid/expired/revoked token |
| 403 | Wrong role, CSRF token missing/invalid, or action not allowed for your role |
| 404 | Not found — also returned for records that belong to someone else (prevents enumeration) |
| 405 | Endpoint exists but not with this HTTP method |
| 409 | Conflict with current data (e.g. paying a cancelled order) |
| 422 | Validation failed or invalid status transition |
| 429 | Too many failed logins (5 per account / 30 per IP in 15 minutes) |
| 500 | Unexpected server error (details only in `storage/logs/php-error.log`) |

## Example session (Postman or curl)

```bash
BASE=http://localhost/isdadiretso/api/index.php/v1

# 1) Token for the consumer
TOKEN=$(curl -s -X POST $BASE/auth/token -H 'Content-Type: application/json' \
  -d '{"email":"maria@isdadiretso.test","password":"Password123!"}' | jq -r .data.token)

# 2) Search the catalog (public)
curl -s "$BASE/products?search=tuna&fulfillment=delivery&sort=price_asc"

# 3) Add to cart (earliest open date is chosen when availability_id is omitted)
curl -s -X POST $BASE/cart/items -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"product_id":1,"quantity":2}'

# 4) Preview delivery fee, then place the pre-order
curl -s -X POST $BASE/checkout/quote -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"fulfillment_type":"delivery","address":"Rizal Street, Central, Mati City"}'
curl -s -X POST $BASE/orders -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"fulfillment_type":"delivery","preferred_date":"<one of allowed_dates from the quote>","time_slot":"09:00-12:00",
       "contact_name":"Maria Santos","contact_phone":"09170000007","address":"Rizal Street, Central, Mati City",
       "payment_method":"cash_on_delivery"}'
```

Then, with a seller token: `PATCH v1/orders/{id}/status {"status":"seller_confirmed"}`; with an admin token: `POST v1/orders/{id}/delivery {"personnel_id":1}`; with the rider token: `PATCH v1/deliveries/{id} {"status":"picked_up"}` … `{"status":"delivered","cash_collected":true}`.

## Resource summary

| Resource | Create | Read | Update | Delete / archive |
|---|---|---|---|---|
| Categories | `POST categories` (admin) | `GET categories` | `PATCH categories/{id}` (admin) | `DELETE categories/{id}` → archived |
| Products | `POST products` (seller, JSON or multipart with `image`) | `GET products`, `GET products/{id}`, `GET products/mine` | `PATCH products/{id}`, `POST products/{id}` (multipart), `PATCH products/{id}/status` | `DELETE products/{id}` → archived |
| Availability | `POST products/{id}/availability` | `GET products/{id}/availability` | `PATCH availability/{id}` | `DELETE availability/{id}` (only if unused) |
| Cart items | `POST cart/items` | `GET cart` | `PATCH cart/items/{id}` | `DELETE cart/items/{id}` |
| Orders | `POST orders` | `GET orders`, `GET orders/{id}` | `PATCH orders/{id}/status` | `POST orders/{id}/cancel` (no hard delete) |
| Deliveries | `POST orders/{id}/delivery` (assign) | `GET deliveries`, `GET deliveries/{id}` | `PATCH deliveries/{id}` | — |
| Payments | `POST orders/{id}/payment` (start online) | in order detail | `POST payments/sandbox`, `PATCH orders/{id}/payment` (admin) | — |
| Notifications | `POST notifications` (admin announcement) | `GET notifications` | `PATCH notifications/{id}/read`, `POST notifications/read-all` | `DELETE notifications/{id}` |
| Support | `POST support-requests`, `POST support-requests/{id}/messages` | `GET support-requests[/{id}]` | `PATCH support-requests/{id}` | closed, not deleted |
| Users (admin) | `POST admin/users` | `GET admin/users` | `PATCH admin/users/{id}`, `PATCH admin/sellers/{id}/verify` | deactivated, not deleted |

All write endpoints validate input on the server (`core/Validator.php` plus service rules) and check both the **role** (route access list) and **ownership** (inside the service).

## Fields added for the Figma screens

| Endpoint | Field | Rule |
|---|---|---|
| `POST v1/auth/login` | `email` | E-mail address **or** registered mobile number |
| `POST v1/cart/items` | `preparation` | `whole` (default), `cleaned` or `sliced`; forced to `whole` when the product does not allow preparation. Each preparation is its own cart line |
| `POST v1/orders`, `POST v1/checkout/quote` | `barangay` | Optional; appended to the delivery address |
| `POST v1/orders` | `agree_terms` | **Required `true`**: consumer accepts that the landed weight may vary slightly |
| `POST v1/support-requests` | `category`, `order_number`, `preferred_contact` | Category `general/order/delivery/payment/quality/account`; order number such as `ISD-2026-0001` must belong to the user (422 otherwise); contact `email` or `sms` |
| `POST/PATCH v1/products` | `allow_preparation`, `fishing_method`, `harvest_location` | Shown on the Product Details page |

