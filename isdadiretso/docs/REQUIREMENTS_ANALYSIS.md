# IsdaDiretso – Requirements Analysis (Phase 1)

**Sources reviewed:** (1) *IsdaDiretso Project Proposal* PDF (35 pages: proposal, implementation guide, database documentation), (2) *Five-Member Task Assignment* PDF (3 pages), (3) the official Figma prototype link, (4) the master development prompt.

## 1. Missing information and conflicts (please resolve with the adviser / team)

| # | Issue | Sources | Decision taken | Action needed |
|---|---|---|---|---|
| 1 | **Figma prototype could not be opened.** The Figma API returned "could not access the requested file" for file key `XVTaDVF2n0TAx2xWfxhJG6`. | Master prompt §1, §10 | UI built from the proposal's visual spec (§9.2: ocean blue, teal, coral, light background, sans-serif, cards/tables/dashboards) with all colours as CSS variables in `assets/css/app.css`. | Share the file with the account used (or set link access to "anyone with the link can view"), then follow `docs/FIGMA_MAPPING.md` to align screens. |
| 2 | **Group size: six vs five members.** Proposal says "exactly six members" (p.1, presentation slides, acceptance criteria, guide p.19). Task Assignment PDF says the group has five and the change needs instructor approval. | Proposal p.1, p.14–15, p.19; Task PDF p.1 | Followed the **five-member** Task Assignment (master prompt says it is the authority). | Member 1 obtains instructor approval and updates the proposal. Do not add a fictitious sixth member. |
| 3 | The implementation guide (proposal p.19) assigns six roles (Member 5 = seller/delivery/admin frontend, Member 6 = QA, APIs, documentation). The Task PDF merges these into Member 5. | Proposal p.19 vs Task PDF | Followed the Task PDF. | None, once #2 is approved. |
| 4 | Master prompt's working structure vs Task PDF: master prompt says Member 5 "assists with" testing and screenshots; the Task PDF makes Member 5 the **owner** of the QA checklist, bug tracking and the complete screenshot collection, and gives Member 3 bearer tokens, cookies and the Postman collection explicitly. | Master prompt §12 vs Task PDF | Followed the Task PDF (reported here instead of silently changing). | None. |
| 5 | Development stack: proposal names **WampServer**; master prompt says **XAMPP or WAMP**. | Proposal §6.4 | Works on both (no Apache-only features required; `.htaccess` adds protection on Apache). | None. |
| 6 | Folder structure: guide p.19–20 proposes `app/`, `public/`, `resources/`; master prompt §11 lists `config/ controllers/ models/ services/ repositories/ adapters/ factories/ strategies/ decorators/ observers/ states/ middleware/ api/ views/ assets/ uploads/ database/ tests/ docs/`. | | Followed the **master prompt** structure (pattern folders make the design patterns easy to show). Non-public folders are blocked by `.htaccess`. | None. |
| 7 | Table names: proposal uses `delivery_details`, `audit_logs`, `seller_profiles`, `delivery_personnel`; master prompt lists "Deliveries", "Activity logs", "Roles", "Consumer profiles", "Product images", "Support messages". | Proposal §8 vs master prompt §6 | Kept the proposal's names and **added** the missing tables (see `docs/DATABASE.md` §6). | None. |
| 8 | Proposal says the prototype has "exactly ten screens"; the guide says screenshots must cover "every page". Some needed pages are not among the ten (seller application, sandbox payment page, profile/password/API tokens, public help, error pages). | Proposal §9.1, guide §17 | The ten core screens are implemented as specified; extra pages are supporting pages and are screenshotted too. | Confirm with the adviser that supporting pages are acceptable. |
| 9 | Multi-seller carts are not addressed. A single order cannot be confirmed by two sellers. | — | Checkout creates **one order per seller** (shown to the consumer before placing). | None. |
| 10 | Who approves listings? Proposal §4.1 says the admin can "approve or monitor listings". | | New products start as **Pending review**; only an administrator can approve. Sellers can archive and resubmit. | None. |
| 11 | Order status names: objectives list "Confirmed"; schema uses `seller_confirmed` / `seller_rejected`. | Proposal §3.2 vs p.33 | Schema values kept; UI shows "Confirmed" / "Rejected". | None. |
| 12 | Reviews table is "optional" and reviews are a "future enhancement". | Proposal §8, §16 | Table created; no UI (avoids a half-finished feature). | Optional future work. |
| 13 | Real payments, SMS, e-mail, maps and weather require keys, approval or cost. | Proposal §5.2, §7 | Adapters for PayMongo, SendGrid, Twilio, Google Maps, Nominatim and OpenWeather are implemented, but **simulated/offline adapters are the default** and labelled in the UI. | Add keys to `.env` only after adviser approval; test mode only. |
| 14 | Service area and coordinates are not specified. | Proposal §5.2 ("selected community") | Demo uses Mati City, Davao Oriental with **approximate** barangay coordinates. Editable in Admin → Settings and seller profiles. | Replace with the partner community's real locations. |
| 15 | Delivery-fee rule not specified. | Proposal §4.2 D | Strategy pattern: distance-based (₱30 + ₱8/km, max 25 km) by default, or flat fee (₱50), switchable in Settings. | Confirm real rates with partner. |
| 16 | Cancellation rules are not defined ("according to system rules"). | Proposal §4.2 E | Consumer may cancel while **Pending**; afterwards only the admin can cancel (with reason). | Confirm with adviser. |

## 2. Requirements checklist

Legend: ✅ implemented and tested · ◐ implemented with a documented limitation

### Functional requirements (proposal §10)

| # | Requirement | Status | Where / evidence |
|---|---|---|---|
| FR1 | Register and log in securely | ✅ | `AuthService`, screens 2; TC-01…TC-12 |
| FR2 | Restrict features by role | ✅ | `RoleFactory` + `WebMiddleware` + route access lists; TC-13…TC-19 |
| FR3 | Sellers create/manage listings | ✅ | Seller → Products; `ProductService`; TC-20…TC-30 |
| FR4 | Show availability, price, quantity, schedule | ✅ | Catalog, product details |
| FR5 | Consumers place pre-orders | ✅ | `CheckoutService`; TC-43…TC-53 |
| FR6 | Validate order and customer information | ✅ | `Validator`, checkout rules; TC-44…TC-46 |
| FR7 | Prevent orders exceeding available quantity | ✅ | Cart checks + row locks at checkout; TC-38, TC-54, TC-123 |
| FR8 | Record every order and its items | ✅ | `orders`, `order_items` (snapshots) |
| FR9 | Sellers confirm or reject orders | ✅ | TC-58, TC-60, TC-61 |
| FR10 | Authorized users update order and delivery statuses | ✅ | `OrderStateMachine`, `DeliveryStateMachine`; TC-57…TC-79 |
| FR11 | Record delivery or pickup information | ✅ | `delivery_details`, pickup details on order |
| FR12 | Record payment method and status | ✅ | `payments`, `PaymentService`; TC-50, TC-76, TC-80…TC-86 |
| FR13 | Order history for consumers | ✅ | My Orders |
| FR14 | Notifications for important events | ✅ | Observers; TC-87…TC-93 |
| FR15 | Basic administrative reports | ✅ | Admin → Reports (CSV/print); TC-101, TC-106 |
| FR16 | Search, filter and sort products | ✅ | TC-31…TC-35 |
| FR17 | Store records in MySQL | ✅ | 25 tables |
| FR18 | External APIs where credentials exist | ◐ | Adapters + factory; simulated by default (see issue #13) |

### Main system functions (proposal §4.2)

| Function | Items | Status |
|---|---|---|
| A. Accounts | consumer/seller/delivery/admin login, registration, profile, password protection, RBAC | ✅ (admin creates rider/admin accounts; sellers apply via "Become a Seller") |
| B. Catalog | name, description, category, price per unit, quantity, availability date, image, seller, status | ✅ |
| C. Search & filter | category, price range, availability date, seller, availability status, delivery/pickup | ✅ all six filters + keyword + sort |
| D. Cart & checkout | add/remove, adjust quantity, subtotal + delivery fee, delivery/pickup, date + time slot, contact & address, review before submit | ✅ |
| E. Order management | incoming orders, confirm/reject, update status, history, cancel by rules, remarks/instructions | ✅ |
| F. Delivery management | address & location, assign personnel, schedule, status, completed/pending lists, basic tracking | ✅ (map needs internet) |
| G. Notifications | confirmation, status change, delivery/pickup reminder, cancellation/schedule change | ✅ (+ admin announcements) |
| H. Reports & dashboard | total, pending, completed orders, sales summary, popular products, seller inventory, delivery performance, cancelled summary | ✅ |

### Ten required screens (proposal §9.1) — see `docs/FIGMA_MAPPING.md` for the item-by-item checklist

All ten ✅, plus supporting pages.

### Final-project requirements (Task PDF ownership matrix)

| Requirement | Status | Evidence |
|---|---|---|
| Creational, structural and behavioral patterns | ✅ | `docs/DESIGN_PATTERNS.md` |
| CRUD API endpoints | ✅ | 70 endpoints, `docs/API_ENDPOINTS.md`, Postman collection |
| API integration | ◐ | Adapters with test-mode/simulated demo, `docs/API_INTEGRATIONS.md` |
| Authentication & security (hashing, sessions, cookies, bearer token, CSRF, roles) | ✅ | `docs/SECURITY.md`; TC-124…TC-130 |
| PHP sessions and cookies | ✅ | `core/Session.php`, remember-me in `AuthService` |
| System documentation | ✅ | `docs/` (convert to Word/PDF for submission) |
| MySQL database | ✅ | `database/` |
| ERD | ✅ | `database/erd/isdadiretso_erd.png/.pdf` |
| Screenshots of every page | ✅ | `docs/screenshots/` (33 images) |

### Non-functional requirements (proposal §11)

| Requirement | How it is met |
|---|---|
| Usability | Consistent buttons/labels, clear empty/loading/error states, inline field errors, confirmation dialogs |
| Performance | Indexed queries, paginated catalog, no N+1 loops on main lists, assets cached with version query strings |
| Security | See `docs/SECURITY.md` |
| Reliability | Transactions with rollback; friendly error messages; order history preserved (RESTRICT + archiving) |
| Maintainability | Layered folders, one class per file, comments explaining each pattern, generated API docs/ERD |
| Compatibility | Standard HTML/CSS/JS, tested in Chromium; no build step |
| Responsiveness | Breakpoints at 1024px, 760px, 420px; collapsible filters and sidebar |
