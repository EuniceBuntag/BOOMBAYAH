# IsdaDiretso

**A Fisherfolk-to-Consumer Seafood Pre-Ordering and Delivery Management System** — capstone project (PHP 8.2+, MySQL/MariaDB, HTML5, CSS3, JavaScript, PDO).

IsdaDiretso connects local fisherfolk directly with consumers. Sellers publish expected catch with availability dates and pre-order deadlines; consumers pre-order, choose delivery or pickup at a time slot, pay in cash or online (sandbox), and track every status change. Administrators verify sellers, approve listings, assign riders, and view reports. Riders handle assigned deliveries.

![Landing page](docs/screenshots/01-landing-page.png)

The interface follows the team's ten Figma frames (navy header, portal sidebars, ISD-YYYY-#### order IDs, preparation options, support desk form). See **[docs/FIGMA_MAPPING.md](docs/FIGMA_MAPPING.md)** for the frame-by-frame mapping and the few intentional differences.

## Quick start (XAMPP on Windows)

1. Install **XAMPP 8.2 or newer** and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\isdadiretso`.
3. Open **http://localhost/phpmyadmin** → *Import* → choose `database/schema.sql` → *Import*. Then import `database/seed.sql` the same way.
4. Open **http://localhost/isdadiretso** and log in with a demo account below.
5. *(Optional, recommended for the demo)* Add 12 days of order history and live orders:
   `C:\xampp\php\php.exe C:\xampp\htdocs\isdadiretso\tests\reset_database.php`

No Composer, Node or `.env` file is needed for the default XAMPP setup (root user, empty password). To change settings, copy `.env.example` to `.env`. See **[docs/INSTALLATION.md](docs/INSTALLATION.md)** for WAMP, troubleshooting and optional API keys.

## Demo accounts (password for all: `Password123!`)

| Role | E-mail | Notes |
|---|---|---|
| Administrator | admin@isdadiretso.test | Full administration |
| Seller | ruben@isdadiretso.test | Dahican Fresh Catch (verified) |
| Seller | nena@isdadiretso.test | Matiao Fisherfolk Stall (verified) |
| Seller (pending) | jomar@isdadiretso.test | Cannot log in until an admin verifies it |
| Delivery | carlo@isdadiretso.test, liza@isdadiretso.test | Riders |
| Consumer | maria@isdadiretso.test, jose@isdadiretso.test, ana@isdadiretso.test | Customers. You can also sign in with the mobile number (e.g. 09170000007) |

All people, addresses and coordinates are fictional demo data.

## What's included

| Area | Where |
|---|---|
| 10 required screens + extra pages (seller application, sandbox payment, profile, help, errors) | `views/pages/` |
| JSON REST API, 70 endpoints (`/api/index.php/v1/...`) | `api/index.php`, `config/api_routes.php`, `controllers/api/` |
| Business logic | `services/` |
| SQL (PDO prepared statements only) | `repositories/` |
| Design patterns: Factory, Adapter, Decorator, Strategy, Observer, State | `factories/`, `adapters/`, `decorators/`, `strategies/`, `observers/`, `states/` |
| Security: sessions, remember-me cookie, bearer tokens, CSRF, RBAC, throttling, upload checks | `core/`, `middleware/`, `services/AuthService.php` |
| Database schema, seed data, ERD | `database/` |
| Automated tests (163 end-to-end checks) | `tests/run_tests.php` → [docs/TEST_RESULTS.md](docs/TEST_RESULTS.md) |
| Postman collection | `docs/postman/IsdaDiretso.postman_collection.json` |

## Documentation

| Document | Content |
|---|---|
| [docs/REQUIREMENTS_ANALYSIS.md](docs/REQUIREMENTS_ANALYSIS.md) | Requirements checklist, gaps and conflicts found in the source documents |
| [docs/FIGMA_MAPPING.md](docs/FIGMA_MAPPING.md) | Screen checklist and Figma alignment steps (**the Figma file could not be accessed**) |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Three-layer architecture, folder structure, request flow, workflows |
| [docs/DATABASE.md](docs/DATABASE.md) | ERD, relationships, normalization, transactions, data dictionary |
| [docs/API.md](docs/API.md) + [docs/API_ENDPOINTS.md](docs/API_ENDPOINTS.md) | API guide and full endpoint catalog |
| [docs/DESIGN_PATTERNS.md](docs/DESIGN_PATTERNS.md) | Each pattern, its classes, and the feature that uses it |
| [docs/API_INTEGRATIONS.md](docs/API_INTEGRATIONS.md) | Payment, maps, e-mail, SMS, weather adapters; simulated vs real; how to connect real services |
| [docs/SECURITY.md](docs/SECURITY.md) | Security controls and where they are implemented |
| [docs/TESTING.md](docs/TESTING.md) + [docs/TEST_RESULTS.md](docs/TEST_RESULTS.md) | Test plan, manual test cases, automated results |
| [docs/TEAM_CONTRIBUTIONS.md](docs/TEAM_CONTRIBUTIONS.md) | Five-member responsibilities mapped to files |
| [docs/DEMO_GUIDE.md](docs/DEMO_GUIDE.md) | Presentation outline and step-by-step live demonstration script |
| [docs/screenshots/](docs/screenshots/) | Screenshots of every page (desktop and mobile) |

## Simulated services (be transparent during evaluation)

Unless API keys are added, these run in **simulated / offline mode** and are labelled that way in the UI and in *Admin → Settings → Integration status*:

- **Online payment:** sandbox page; no real money. A payment is marked *paid* only when the consumer approves the test payment, the rider records cash collected, or the seller records cash received.
- **E-mail/SMS:** written to `storage/logs/email.log` and `sms.log`.
- **Maps:** offline gazetteer with **approximate** coordinates for Mati City barangays; the Leaflet map preview needs internet.
- **Weather:** shows "not configured" until an OpenWeather key is added. No weather data is invented.

## License / data

Academic capstone project. Seed data is fictional. The product illustrations in `uploads/products/seed-*.png` are original drawings generated by `tools/make_seed_images.py`; sellers can replace them with real photos through the product form.
