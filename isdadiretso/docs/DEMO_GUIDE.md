# IsdaDiretso – Final Presentation and Demonstration Guide

## Before the presentation (30 minutes before)

1. Start Apache and MySQL in XAMPP.
2. Reset to a clean demo state: `C:\xampp\php\php.exe tests\reset_database.php` (adds order history + live orders).
3. Open four browser profiles or windows (or one normal + three private windows) and log in:
   - **Consumer** – maria@isdadiretso.test
   - **Seller** – ruben@isdadiretso.test (Dahican Fresh Catch)
   - **Rider** – carlo@isdadiretso.test
   - **Admin** – admin@isdadiretso.test
   Password for all: `Password123!`
4. Open Postman with the collection imported; open phpMyAdmin on the `isdadiretso` database.
5. Have backup screenshots ready (`docs/screenshots/`) in case of hardware problems.
6. If there is no internet, maps show a text fallback; everything else works offline.

## Presentation outline (follows proposal §12, ~20 minutes)

| # | Slide | Speaker | Key points |
|---|---|---|---|
| 1 | Title | Member 1 | IsdaDiretso, subtitle, five members, section, subject, instructor, date |
| 2 | Background of the problem | Member 1 | Roadside/market/social-media selling; unclear availability, missed orders, delivery coordination |
| 3 | Proposed solution | Member 1 | One platform for listing, pre-ordering, order management, delivery coordination, reports |
| 4 | Purpose and objectives | Member 2 | General purpose + 12 specific objectives |
| 5 | System description and users | Member 2 | Consumer, seller/fisherfolk, delivery personnel, administrator |
| 6 | Scope and limitations | Member 2 | Pre-ordering (not real-time stock), simulated payment unless approved, approximate maps |
| 7 | Technologies and tools | Member 3 | HTML5, CSS3, JavaScript, PHP 8.2, MySQL/MariaDB, PDO, XAMPP/WAMP, VS Code, Git, Postman |
| 8 | Architecture and database | Member 2 & 3 | Three-layer diagram (`ARCHITECTURE.md`), ERD, transactions with row locks |
| 9 | Design patterns | Member 3 | Factory, Adapter, Decorator, Strategy, Observer, State — each with its feature |
| 10 | APIs and security | Member 5 & 3 | 70 endpoints, bearer tokens, adapters (simulated vs real), security checklist |
| 11 | **Live demonstration** | Members 4 & 5 | Script below |
| 12 | Testing | Member 5 | 163/163 automated tests, manual checklist, bugs fixed |
| 13 | Expected benefits & future work | Member 4 | Benefits per user group; native app, GPS tracking, reviews, payouts |
| 14 | Conclusion, Q&A | Member 1 | |

## Live demonstration script (~10 minutes)

### Part A – Consumer pre-order (Member 4)
1. **Landing page**: point out Browse Seafood, Become a Seller, featured products, delivery/pickup info.
2. **Catalog**: search "tuna"; filter *Delivery*, sort by price; show badges ("Available tomorrow", "Pickup only").
3. **Product details** (Yellowfin Tuna): pick an availability date (remaining kg + deadline), set 2 kg, *Add to cart*.
4. Add *Alimasag (Blue Crab)* from the catalog (different seller).
5. **Cart & checkout**: show per-seller groups and the live delivery fee (distance strategy, "₱30 base + ₱8/km × … km"). Choose date, time slot, Cash on delivery, add instructions, **Place pre-order** → two orders (one per seller).
6. **Order tracking**: progress bar, timeline "Pending", payment *Pending*, rider *Not yet assigned*.

### Part B – Seller (Member 5)
7. Seller dashboard: new order in "Awaiting confirmation" (and the notification bell).
8. **Confirm** → **Start preparing** → **Packed — ready for rider**. Switch to the consumer window and refresh: timeline updated, notifications received.
9. Products tab → *Availability*: show the reserved quantity increased; try to set quantity below reserved → error.

### Part C – Admin dispatch and rider (Member 5)
10. Admin → **Deliveries → Needs a rider** → assign Carlo.
11. Rider window: the delivery appears with customer, phone, address, items and cash to collect. Click **Picked up from seller** (order → Out for Delivery).
12. Click **Failed attempt** without remarks → blocked; add "Customer not home" → order returns to Ready; admin re-assigns.
13. Rider: Picked up → **Delivered** with "I collected ₱… in cash" → consumer sees **Completed** and payment **Paid**.

### Part D – Online sandbox payment (Member 4)
14. Consumer: order *Lato Seaweed* for **Pickup** with **Online payment** → order page → **Pay now** → sandbox page (clearly labelled) → **Decline** (Failed) → **Try again** → **Approve** (Paid). Explain: no real money; PayMongo test mode ready via adapter.

### Part E – Admin oversight (Member 1 / 5)
15. Overview: totals, alerts, 14-day sales chart, popular seafood, recent activity.
16. Users: verify the pending seller *Masao Bay Seafoods*; Products: approve *Malasugue (Blue Marlin)*.
17. Reports: date range, CSV export, print to PDF.
18. Activity logs: show the order/delivery/payment events just performed.
19. Settings: switch delivery fee to *Flat*, refresh a checkout quote (Strategy pattern); show Integration status with "Simulated" labels.
20. Notifications & support: submit a support request as consumer (reference number), reply as admin.

### Part F – API and security (Member 3)
21. Postman: `POST v1/auth/token` → `GET v1/products/mine` with the bearer token.
22. As consumer token, call `GET v1/admin/users` → **403**; call `GET v1/orders/{another customer's id}` → **404**.
23. `PATCH v1/orders/{pending id}/status {"status":"completed"}` as seller → refused by the state machine.
24. phpMyAdmin: `users.password_hash` (bcrypt), `api_tokens.token_hash` (SHA-256), `order_status_history`, `audit_logs`.

## Likely panel questions (prepared answers)

| Question | Answer pointer |
|---|---|
| How do you stop two customers buying the last kilo? | Transaction + `SELECT … FOR UPDATE` on availability rows, re-check, CHECK constraint (TC-54, TC-123). |
| Is payment real? | No — sandbox adapter by default (proposal §7.2). PayMongo adapter is implemented for test mode; paid status only from real evidence. |
| Why one order per seller? | Each seller confirms, prepares and is paid separately. |
| What if the catch fails? | Seller rejects with a reason; reserved stock released; consumer notified; paid online orders refunded (observer). |
| How are roles enforced? | Page access via role objects, endpoint access lists, ownership checks inside services; 404 for others' records. |
| Where are the design patterns? | `docs/DESIGN_PATTERNS.md` table – each pattern, classes, feature, tests. |
| Why didn't you follow Figma exactly? | The file could not be accessed; design follows proposal §9.2 with tokens ready to align (`docs/FIGMA_MAPPING.md`). |
| Limitations? | Approximate offline maps, simulated payment/e-mail/SMS without keys, no native app, no real-time GPS. |
