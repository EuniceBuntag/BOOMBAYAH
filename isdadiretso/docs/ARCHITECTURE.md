# IsdaDiretso – System Architecture

## 1. Three-layer architecture (proposal §6.5)

```mermaid
flowchart LR
    subgraph Presentation["Presentation layer (HTML5, CSS3, JavaScript)"]
      V[views/ templates] --- JS[assets/js/app.js<br/>fetch + CSRF header]
    end
    subgraph Application["Application layer (PHP 8.2)"]
      FC[index.php<br/>web front controller] --> MW[middleware/<br/>WebMiddleware · ApiAuthMiddleware]
      API[api/index.php<br/>ApiRouter] --> MW
      MW --> C[controllers/<br/>web + api]
      C --> S[services/<br/>business rules]
      S --> P[patterns:<br/>factories · strategies · states · observers · decorators]
      S --> AD[adapters/<br/>payment · maps · email · sms · weather]
    end
    subgraph Data["Data layer"]
      R[repositories/<br/>PDO prepared statements] --> DB[(MySQL / MariaDB<br/>isdadiretso)]
    end
    V -->|GET pages| FC
    JS -->|JSON| API
    S --> R
    AD -->|HTTPS, server-side keys| EXT[(External APIs:<br/>PayMongo, Nominatim/Google,<br/>SendGrid, Twilio, OpenWeather)]
```

**Request flow:** Browser → `index.php?page=…` (pages) or `api/index.php/v1/…` (JSON) → middleware (session/bearer token, CSRF, role) → controller → service (validation, rules, transactions, design patterns) → repository (SQL) → MySQL / external adapter → JSON or HTML response.

Pages are rendered on the server with data from the services; every **change** (add to cart, confirm order, update delivery…) is sent with `fetch()` to the API. The same API is used by Postman with bearer tokens, so the website and external clients share one set of rules.

## 2. Folder structure

```
isdadiretso/
├── index.php              Web front controller (index.php?page=...)
├── bootstrap.php          Autoloader, .env, error handling, secure session
├── api/index.php          JSON API entry (+ .htaccess for /api/v1/ pretty URLs)
├── config/                Database.php (PDO), api_routes.php (all 70 endpoints)
├── core/                  Request, Response, Session, Csrf, Auth, Validator, View, ApiRouter, HttpClient, helpers
├── middleware/            WebMiddleware (page access), ApiAuthMiddleware (token/session, CSRF, roles)
├── controllers/
│   ├── web/PageController.php   prepares data for each page
│   └── api/*ApiController.php   JSON endpoints
├── services/              AuthService, ProductService, CartService, CheckoutService, OrderService,
│                          DeliveryService, PaymentService, NotificationService, SupportService,
│                          AdminService, ReportService, SellerService, UploadService, AuditLogger, Settings
├── repositories/          One class per table group; the ONLY place with SQL
├── models/roles/          UserRole + ConsumerRole / SellerRole / DeliveryRole / AdminRole
├── factories/             RoleFactory, IntegrationFactory, StrategyFactory            (Factory)
├── adapters/              payment/, maps/, notification/, weather/                    (Adapter)
├── decorators/            AuditLoggingProductRepository, ProductCard badges           (Decorator)
├── strategies/            delivery/ (fee), payment/ (method)                          (Strategy)
├── observers/             OrderEventDispatcher + 6 observers                          (Observer)
├── states/                OrderStateMachine, DeliveryStateMachine                     (State)
├── views/                 layouts/ (main, dashboard, auth), pages/ (screens), partials/
├── assets/                css/app.css (design system), js/app.js, img/
├── uploads/products/      product images (.htaccess blocks script execution)
├── storage/logs/          php-error.log, simulated email.log / sms.log (blocked from the web)
├── database/              schema.sql, seed.sql, generate_demo_orders.php, erd/
├── tests/                 run_tests.php, reset_database.php, screenshots.py, generate_api_docs.php, send_reminders.php
├── tools/                 make_seed_images.py
└── docs/                  documentation, screenshots, Postman collection
```

`.htaccess` at the root denies web access to every folder except `api/`, `assets/` and `uploads/`, and to `.env`, `.sql`, `.md` and log files.

## 3. Main workflows

### Consumer pre-order (proposal §9.3)

```mermaid
sequenceDiagram
    actor C as Consumer
    participant UI as Browser
    participant API as API (OrderApiController)
    participant CS as CheckoutService
    participant DB as MySQL
    participant OBS as Observers
    C->>UI: Add to cart (date + quantity)
    UI->>API: POST v1/cart/items
    API->>DB: validate stock, min/max, deadline
    C->>UI: Checkout (delivery/pickup, date, slot, payment)
    UI->>API: POST v1/checkout/quote (fee preview, Strategy)
    UI->>API: POST v1/orders
    API->>CS: placeOrder()
    CS->>DB: BEGIN; SELECT ... FOR UPDATE availability
    CS->>DB: insert order(s), items, payment, delivery; reserve stock
    CS->>OBS: order.created
    OBS->>DB: history, notifications, audit log
    CS->>DB: COMMIT
    OBS-->>C: e-mail (simulated adapter)
```

### Order and delivery state machines

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> seller_confirmed: seller/admin
    pending --> seller_rejected: seller/admin (reason)
    pending --> cancelled: customer/admin
    seller_confirmed --> preparing: seller/admin
    preparing --> ready_for_pickup: seller/admin
    ready_for_pickup --> completed: seller/admin (pickup orders)
    ready_for_pickup --> out_for_delivery: rider picks up (delivery orders)
    out_for_delivery --> completed: rider delivered
    out_for_delivery --> ready_for_pickup: failed attempt (remarks)
    seller_confirmed --> cancelled: admin
    preparing --> cancelled: admin
    ready_for_pickup --> cancelled: admin
    out_for_delivery --> cancelled: admin
    completed --> [*]
```

Delivery record: `unassigned → assigned (admin) → picked_up → out_for_delivery → delivered | failed → assigned (admin re-assigns)`. Each delivery change drives the order through `OrderService::transition()`, so the two can never disagree.

### Seller, delivery and administrator flows

- **Seller:** Login → Dashboard → Add/edit product (pending review) → set availability dates → receive pre-order notification → Confirm/Reject → Preparing → Ready (pickup: mark picked up & cash received).
- **Delivery:** Login → Assigned deliveries → view customer, address, map, items, amount to collect → Picked up (only when seller marked ready) → On the way → Delivered (cash collected) or Failed (remarks) → History.
- **Administrator:** Login → Overview (alerts) → verify sellers, approve products → monitor orders → assign/re-assign riders → reports (CSV/print) → support replies → activity logs → settings & integrations → announcements.

## 4. Key implementation decisions

| Decision | Why |
|---|---|
| No framework, no Composer; small autoloader | Runs on any XAMPP/WAMP install; easy for students to read and present. |
| Server-rendered pages + JSON API for actions | Fast first load, simple PHP templates, and every business rule lives once in the API/services. |
| Services hold rules, repositories hold SQL | Controllers stay thin; SQL injection surface limited to one layer with prepared statements. |
| Status changes only through state machines | Prevents invalid jumps (e.g. pending → completed) even through Postman. |
| Observers for side effects | Order code does not need to know about notifications, refunds, stock release, audit logs. |
| Simulated adapters by default | The system works offline for the demo and never pretends a real payment/SMS happened. |
| 404 for records the user does not own | Does not reveal that another user's order exists. |
| Dates relative to import day in seed data | The demo catalog never "expires" between rehearsals. |
