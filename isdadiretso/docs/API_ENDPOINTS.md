# IsdaDiretso – API Endpoint Catalog

_Generated from `config/api_routes.php` by `tests/generate_api_docs.php`._

**Base URL:** `http://localhost/isdadiretso/api/index.php/` (or `http://localhost/isdadiretso/api/` with mod_rewrite)

**Authentication:** browser session cookie + `X-CSRF-Token` header for POST/PATCH/DELETE, **or** `Authorization: Bearer <token>` from `POST v1/auth/token` (no CSRF needed).

**Response format:** `{"success": true, "message": "...", "data": ...}` · errors: `{"success": false, "message": "...", "errors": {"field": "message"}}`

**Status codes:** 200 OK · 201 Created · 400 bad JSON · 401 not logged in / bad token · 403 wrong role, ownership or CSRF · 404 not found (also used for records you do not own) · 405 wrong method · 409 conflict · 422 validation · 429 too many login attempts · 500 server error

Total endpoints: **70**

## Authentication & profile

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `POST` | `v1/auth/register` | Public | `{"full_name":"Juan Dela Cruz","email":"juan@example.com","phone":"09171234567","address":"Purok 2, Dahican, Mati City","password":"Secret123!","password_confirmation":"Secret123!"}` |
| `POST` | `v1/auth/register-seller` | Public | `{"full_name":"Pedro Santos","email":"pedro@example.com","phone":"09179998888","business_name":"Tamisan Catch","pickup_address":"Tamisan, Mati City","password":"Secret123!","password_confirmation":"Secret123!"}` |
| `POST` | `v1/auth/register-rider` | Public | multipart/form-data: `full_name, email, phone, address, vehicle_type, license_number, license_expiry, password, password_confirmation, agree_terms=1` + file `license_photo` (JPG/PNG/WEBP, max 5 MB). Account stays pending until an admin approves. |
| `POST` | `v1/auth/login` | Public | `{"email":"maria@isdadiretso.test","password":"Password123!","remember":true}` |
| `POST` | `v1/auth/token` | Public (no CSRF) | `{"email":"{{email}}","password":"Password123!","token_name":"Postman"}` |
| `POST` | `v1/auth/logout` | Any logged-in user | — |
| `GET` | `v1/auth/me` | Any logged-in user | — |
| `PATCH` | `v1/auth/profile` | Any logged-in user | `{"full_name":"Maria Santos","phone":"09170000007","address":"Rizal Street, Central, Mati City"}` |
| `PATCH` | `v1/auth/seller-profile` | Seller | `{"business_name":"Dahican Fresh Catch","bio":"Hook-and-line fishers","pickup_address":"Purok 3, Dahican, Mati City"}` |
| `POST` | `v1/auth/password` | Any logged-in user | `{"current_password":"Password123!","new_password":"NewSecret123!","new_password_confirmation":"NewSecret123!"}` |
| `GET` | `v1/auth/api-tokens` | Any logged-in user | — |
| `POST` | `v1/auth/api-tokens` | Any logged-in user | `{"token_name":"Postman"}` |
| `DELETE` | `v1/auth/api-tokens/{id}` | Any logged-in user | — |

## Categories

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/categories` | Public | — |
| `POST` | `v1/categories` | Admin | `{"name":"Bivalves","description":"Clams and oysters"}` |
| `PATCH` | `v1/categories/{id}` | Admin | `{"name":"Fish","status":"active"}` |
| `DELETE` | `v1/categories/{id}` | Admin | — |

## Products & availability

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/products` | Public | `?search=tuna&category_id=1&min_price=100&max_price=400&available_on=&seller_id=&availability=available&fulfillment=delivery&sort=price_asc&page=1&per_page=12` |
| `GET` | `v1/products/mine` | Seller | — |
| `GET` | `v1/products/{id}` | Public | — |
| `POST` | `v1/products` | Seller | `{"category_id":1,"name":"Tanigue","description":"Spanish mackerel","price":360,"unit":"kg","min_order_qty":1,"max_order_qty":5,"allow_delivery":true,"allow_pickup":true,"allow_preparation":true,"fishing_method":"Hook-and-line","harvest_location":"Pujada Bay"}` |
| `PATCH` | `v1/products/{id}` | Seller, Admin | `{"price":340,"description":"Updated description"}` |
| `POST` | `v1/products/{id}` | Seller, Admin | — |
| `PATCH` | `v1/products/{id}/status` | Seller, Admin | `{"status":"active"}` |
| `DELETE` | `v1/products/{id}` | Seller, Admin | — |
| `GET` | `v1/products/{id}/availability` | Public | — |
| `POST` | `v1/products/{id}/availability` | Seller, Admin | `{"available_date":"{{future_date}}","quantity_available":20,"preorder_deadline":null}` |
| `PATCH` | `v1/availability/{id}` | Seller, Admin | `{"quantity_available":25}` |
| `DELETE` | `v1/availability/{id}` | Seller, Admin | — |

## Cart & checkout

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/cart` | Consumer | — |
| `POST` | `v1/cart/items` | Consumer | `{"product_id":1,"availability_id":null,"quantity":2,"preparation":"cleaned"}` |
| `PATCH` | `v1/cart/items/{id}` | Consumer | `{"quantity":3}` |
| `DELETE` | `v1/cart/items/{id}` | Consumer | — |
| `POST` | `v1/checkout/quote` | Consumer | `{"fulfillment_type":"delivery","address":"Rizal Street, Central, Mati City"}` |

## Orders

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `POST` | `v1/orders` | Consumer | `{"fulfillment_type":"delivery","preferred_date":"{{future_date}}","time_slot":"09:00-12:00","contact_name":"Maria Santos","contact_phone":"09170000007","address":"Rizal Street, Central, Mati City","payment_method":"cash_on_delivery","barangay":"Central","special_instructions":"Near the city plaza","agree_terms":true}` |
| `GET` | `v1/orders` | Consumer, Seller, Admin | `?status=pending&search=&from=&to=` |
| `GET` | `v1/orders/{id}` | Any logged-in user | — |
| `PATCH` | `v1/orders/{id}/status` | Seller, Admin, Consumer | `{"status":"seller_confirmed","note":null}` |
| `POST` | `v1/orders/{id}/cancel` | Consumer, Admin | `{"note":"Changed my mind"}` |

## Payments

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `POST` | `v1/orders/{id}/payment` | Consumer | — |
| `POST` | `v1/payments/sandbox` | Consumer | `{"reference":"SIM-XXXXXXXXXX","outcome":"approve"}` |
| `PATCH` | `v1/orders/{id}/payment` | Admin | `{"status":"paid","note":"OR #1234"}` |

## Deliveries

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/deliveries` | Delivery, Admin | `?group=active` |
| `GET` | `v1/deliveries/{id}` | Delivery, Admin | — |
| `PATCH` | `v1/deliveries/{id}` | Delivery, Admin | `{"status":"picked_up","remarks":null,"cash_collected":false}` |
| `POST` | `v1/orders/{id}/delivery` | Admin | `{"personnel_id":1,"remarks":null}` |
| `POST` | `v1/deliveries/{id}/location` | Delivery (assigned rider) | `{"latitude":6.9551,"longitude":126.2166,"accuracy":12}` - only while the delivery is picked up / out for delivery |
| `GET` | `v1/orders/{id}/tracking` | Order owner, seller, admin, assigned rider | Live rider position, distance and ETA for the order map |
| `PATCH` | `v1/delivery/availability` | Delivery | `{"availability_status":"available"}` |
| `GET` | `v1/delivery-personnel` | Admin | — |

## Notifications & support

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/notifications` | Any logged-in user | `?filter=unread` |
| `PATCH` | `v1/notifications/{id}/read` | Any logged-in user | — |
| `POST` | `v1/notifications/read-all` | Any logged-in user | — |
| `DELETE` | `v1/notifications/{id}` | Any logged-in user | — |
| `POST` | `v1/notifications` | Admin | `{"audience":"customer","title":"Fresh tuna this weekend","message":"Order before Friday 6 PM."}` |
| `GET` | `v1/support-requests` | Any logged-in user | — |
| `POST` | `v1/support-requests` | Any logged-in user | `{"category":"delivery","order_number":"ISD-2026-0001","subject":"Late delivery","message":"My order arrived one hour late.","preferred_contact":"email"}` |
| `GET` | `v1/support-requests/{id}` | Any logged-in user | — |
| `POST` | `v1/support-requests/{id}/messages` | Any logged-in user | `{"message":"Thank you for the update."}` |
| `PATCH` | `v1/support-requests/{id}` | Any logged-in user | `{"status":"resolved"}` |

## Administration

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/admin/summary` | Admin | — |
| `GET` | `v1/admin/users` | Admin | `?role=seller&status=&search=` |
| `POST` | `v1/admin/users` | Admin | `{"role":"delivery","full_name":"New Rider","email":"rider@example.com","phone":"09175554444","password":"Temp1234!","vehicle_type":"Motorcycle"}` |
| `PATCH` | `v1/admin/users/{id}` | Admin | `{"account_status":"blocked"}` |
| `PATCH` | `v1/admin/sellers/{id}/verify` | Admin | `{"decision":"verified"}` |
| `PATCH` | `v1/admin/riders/{id}/verify` | Admin | `{"decision":"verified"}` or `{"decision":"rejected","reason":"License photo is blurry"}` |
| `GET` | `v1/admin/riders/{id}/license-photo` | Admin | Streams the rider's private license image (each view is audit-logged) |
| `GET` | `v1/admin/products` | Admin | — |
| `GET` | `v1/admin/reports` | Admin | `?from=2026-12-01&to=2026-12-31` |
| `GET` | `v1/admin/audit-logs` | Admin | — |
| `GET` | `v1/admin/settings` | Admin | — |
| `PATCH` | `v1/admin/settings` | Admin | — |

## External integrations

| Method | Endpoint | Access | Example body / query |
|---|---|---|---|
| `GET` | `v1/integrations/status` | Admin | `?probe=1` to re-test weather |
| `GET` | `v1/integrations/geocode` | Any logged-in user | `?address=Dahican, Mati City` |
| `GET` | `v1/integrations/weather` | Any logged-in user | — |
