# IsdaDiretso – Five-Member Task Distribution and Contributions

Authority: **Five-Member Task Assignment PDF**. Replace "Member 1–5" with the actual names once the instructor approves the five-member group (see `REQUIREMENTS_ANALYSIS.md`, issues #2–#4).

> This file maps each member's assigned responsibility to the files and evidence in the repository, so each person can explain and defend their part. Before submission, each member should confirm or adjust the "Contribution notes" column to reflect what they personally did and understood. Do not claim work that a member did not do.

## Member 1 – Project Lead, Documentation, and Integration

| Responsibility (Task PDF) | Files / evidence |
|---|---|
| Requirements tracking, task coordination, GitHub issues | `docs/REQUIREMENTS_ANALYSIS.md` (checklist + conflicts), GitHub Issues/Projects |
| Integration of all branches | `bootstrap.php`, `index.php`, `config/api_routes.php` (where every module meets) |
| Final system documentation (PDF/DOCX) | `README.md`, `docs/*.md` → export into the final Word/PDF document (outline in §"Final document" below) |
| Presentation script, coordination with instructor | `docs/DEMO_GUIDE.md` |
| Final submission folder | release ZIP from GitHub |
| Support role | Landing page (screen 1), ERD review, authentication & security documentation |

## Member 2 – Database and ERD Developer

| Responsibility | Files / evidence |
|---|---|
| MySQL schema, relationships, indexes, foreign keys | `database/schema.sql` |
| Seed/demo data | `database/seed.sql`, `database/generate_demo_orders.php` |
| Backup/export, database testing | `docs/DATABASE.md` §7, tests TC-118–TC-123, `tests/reset_database.php` |
| ERD generation, data dictionary | `database/erd/` (PNG, PDF, SVG, generator), `docs/DATABASE.md` §8 |
| Support role | Catalog, product details, seller dashboard and admin queries: `repositories/ProductRepository.php`, `ReportRepository.php` |

## Member 3 – PHP Backend, API, Authentication, and Security Developer

| Responsibility | Files / evidence |
|---|---|
| PHP routing, controllers | `core/ApiRouter.php`, `controllers/api/`, `controllers/web/PageController.php` |
| CRUD endpoints, PDO repositories | `config/api_routes.php`, `repositories/`, `config/Database.php` |
| Registration/login, hashing, sessions, cookies, bearer tokens | `services/AuthService.php`, `core/Session.php`, `core/Auth.php` |
| Role access, CSRF, validation | `middleware/`, `core/Csrf.php`, `core/Validator.php`, `models/roles/` |
| Design patterns | `factories/`, `strategies/`, `observers/`, `states/`, `decorators/`; `docs/DESIGN_PATTERNS.md` |
| Postman collection, security checklist | `docs/postman/`, `docs/API.md`, `docs/API_ENDPOINTS.md`, `docs/SECURITY.md` |
| Business services | `services/CheckoutService.php`, `OrderService.php`, `CartService.php`, `ProductService.php`, `PaymentService.php` |

## Member 4 – Consumer Frontend Developer (Screens 1–6)

| Responsibility | Files / evidence |
|---|---|
| Responsive HTML/CSS/JS | `assets/css/app.css` (design system), `assets/js/app.js` (fetch, forms, modals, maps) |
| 1 Landing | `views/pages/home.php` |
| 2 Login / registration | `views/pages/login.php`, `register.php`, `register-seller.php`, `views/layouts/auth.php` |
| 3 Catalog | `views/pages/catalog.php`, `views/partials/product-card.php` |
| 4 Product details | `views/pages/product.php` |
| 5 Cart / checkout | `views/pages/cart.php` |
| 6 Order tracking | `views/pages/orders.php`, `order.php`, `pay.php` |
| Fetch/AJAX integration, frontend validation | `data-api` forms/buttons in `app.js`; checkout quote script |
| Consumer screenshots | `docs/screenshots/01–06, 13*` |
| Figma alignment | `docs/FIGMA_MAPPING.md` (pending Figma access) |
| Support role | Notifications & support center (screen 10) |

## Member 5 – Seller, Delivery, Admin, APIs, QA, and Screenshots (Screens 7–10)

| Responsibility | Files / evidence |
|---|---|
| 7 Seller dashboard | `views/pages/seller.php`, `views/partials/order-rows.php`, `bar-chart.php`, `services/SellerService.php` |
| 8 Delivery dashboard | `views/pages/delivery.php`, `services/DeliveryService.php` |
| 9 Admin dashboard | `views/pages/admin.php`, `services/AdminService.php`, `services/ReportService.php` |
| 10 Notifications / support | `views/pages/notifications.php`, `help.php`, `services/NotificationService.php`, `SupportService.php` |
| External API test adapters | `adapters/`, `factories/IntegrationFactory.php`, `controllers/api/IntegrationApiController.php`, `docs/API_INTEGRATIONS.md` |
| Postman/browser testing, bug tracking, test report | `tests/run_tests.php`, `docs/TESTING.md`, `docs/TEST_RESULTS.md` |
| Complete screenshot collection, final QA checklist | `tests/screenshots.py`, `docs/screenshots/`, `docs/TESTING.md` §4 |

## Ten-screen ownership (from the Task PDF)

| Screen | Owner | Support |
|---|---|---|
| 1 Landing Page | Member 4 | Member 1 |
| 2 Consumer Registration and Login | Member 4 | Member 3 |
| 3 Consumer Product Catalog | Member 4 | Members 2, 3 |
| 4 Product Details | Member 4 | Member 2 |
| 5 Shopping Cart and Checkout | Member 4 | Member 3 |
| 6 Consumer Order Tracking | Member 4 | Members 3, 5 |
| 7 Seller Dashboard | Member 5 | Members 2, 3 |
| 8 Delivery Personnel Dashboard | Member 5 | Members 3, 5 (as written in the Task PDF) |
| 9 Administrator Dashboard | Member 5 | Members 1, 2, 3 |
| 10 Notifications and Support Center | Member 5 | Members 3, 4 |

_Note:_ the Task PDF lists Member 5 as both owner and support for screen 8; Member 1 should confirm whether another member was intended as support.

## Completion checklist (from the Task PDF)

| Item | Responsible | Status |
|---|---|---|
| Instructor approval for five-member group | Member 1 | **Pending** (outside the system) |
| Final MySQL schema and seed data | Member 2 | Done |
| ERD matches database | Member 2 | Done (generated from the live schema) |
| CRUD APIs tested | Member 3 | Done (Postman collection + automated tests) |
| Authentication, sessions, cookies and security tested | Member 3 | Done (TC-01–TC-19, TC-112–TC-130) |
| Consumer screens 1–6 completed | Member 4 | Done (Figma comparison pending access) |
| Screens 7–10 and external API adapters completed | Member 5 | Done (real providers need keys) |
| All pages have screenshots | Member 5 | Done (33 screenshots) |
| Final documentation and presentation completed | Member 1 + all | Markdown complete; export to Word/PDF and slides pending |

## Shared rules (Task PDF) — how the repository supports them

- Separate Git branches + pull requests: suggested branches `feature/database`, `feature/backend-api`, `feature/consumer-ui`, `feature/dashboards`, `docs/final`.
- No `.env`, passwords, API keys, real customer data or private screenshots in Git: `.gitignore` excludes `.env` and logs; all seed data is fictional.
- Every feature has validation and clear error messages: `core/Validator.php` + inline field errors.
- Database changes → update ERD and data dictionary: rerun `database/erd/generate_erd.py` and the dictionary query in `docs/DATABASE.md`.
- API changes → update Postman and endpoint catalog: rerun `php tests/generate_api_docs.php`.

## Final document outline (Member 1)

Title & members · Purpose and objectives · System description & users · Technologies and tools · DBMS (from `DATABASE.md`) · APIs and purposes, simulated vs enabled (`API_INTEGRATIONS.md`) · Three-layer architecture (`ARCHITECTURE.md`) · Design patterns (`DESIGN_PATTERNS.md`) · API endpoint catalog (`API_ENDPOINTS.md`) · Authentication, sessions, cookies, security (`SECURITY.md`) · ERD · Screenshots with captions and role · Test results and limitations (`TESTING.md`, `TEST_RESULTS.md`) · Section, subject, instructor, date.
