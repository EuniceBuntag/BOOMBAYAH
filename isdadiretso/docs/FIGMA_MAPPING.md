# IsdaDiretso – Figma Mapping and Screen Implementation Checklist

## Source of the design

The Figma file itself (`https://www.figma.com/design/XVTaDVF2n0TAx2xWfxhJG6/IsdaDiretso`) could not be opened through the Figma API ("could not access the requested file"). The team supplied **exported screenshots of the ten Figma frames**, and the interface was rebuilt to follow them: layout, navigation, components, labels and colours. Values were measured from the images, so exact pixel sizes may differ slightly from the Figma source. Check them in Dev Mode once the file is shared.

### Design tokens taken from the frames (`assets/css/app.css` → `:root`)

| Figma element | Token / value |
|---|---|
| Header bar | `--navy-800 #0b2d55` |
| Footer | `--navy-900 #0a2545` |
| Primary buttons, active nav, stepper | `--navy-700 #0c3461` |
| "Featured catch" band, soft buttons (Add to Cart, Contact Seller) | `--blue-200 #c4d4e3` |
| Info panels (price box, instructions, note boxes) | `--blue-100 #e3ecf5` |
| Page background | `--bg #f2f5f9` |
| Status colours (Available, Closing soon, Limited stock, Failed) | green `#22a35a`, orange `#ef8a14`, red `#d92d20` |
| Headings / body | **Poppins** / **Inter**, 14 px base (falls back to Segoe UI/Roboto offline) |
| Radius / shadow | 6 / 8 / 12 px; soft shadow `0 2px 8px rgba(11,45,85,.08)` |

## Screen implementation checklist

| # | Figma frame | View file(s) | Screenshot | What matches the frame | Notes / intentional differences |
|---|---|---|---|---|---|
| 1 | Landing Page | `views/pages/home.php` | `01`, `13a` | Navy header with Browse Seafood / Track Order / Support, Login + Register; hero "Fresh catch. Direct to your doorstep." with two buttons and live counts; harbour image card; Featured Catch band with 3 cards; How it works; 4-column footer | Hero image is an original illustration (`tools/make_hero.py`), not a stock photo. Counts come from the database |
| 2 | Consumer Registration and Login | `login.php` (Sign In / Create Account tabs), `register-seller.php` | `02a`–`02c` | Gradient side panel with three benefits; underlined tabs; "Email or Mobile Number"; eye toggle; Forgot Password? | Login accepts e-mail **or** mobile number. Google/Facebook buttons left out (no OAuth credentials, so they would not work). "Forgot Password?" opens the Help Center (no e-mail reset in the demo). A clearly labelled capstone quick-login box was added |
| 3 | Consumer Product Catalog | `catalog.php`, `partials/product-card.php` | `03`, `03b`, `13b` | Filter sidebar (price range, availability date, fisherfolk group, status, Delivery/Self-Pickup checkboxes); Pre-Order Guide card; search + Sort By; category chips; status badge, seller group, price box with Catch Date, View Details + cart icon; "Showing x–y of N" pagination | Badges come from the Decorator chain (Sold out › Closing soon › Limited stock › Available) |
| 4 | Product Details | `product.php` | `04`, `13c` | Breadcrumb; category + Verified Seller tags; info band (price, deadline, catch date); Catch Date options; Preparation Options (Whole / Cleaned & Gutted / Sliced); quantity box with subtotal; delivery/pickup boxes; Pre-Order Now + Add to Cart; Catch Information card; seller strip; other products from the same seller | Preparation, fishing method and harvest location are real fields (`products.allow_preparation`, `fishing_method`, `harvest_location`; `cart_items/order_items.preparation`) |
| 5 | Shopping Cart and Checkout | `cart.php` | `05` | 4-step stepper; item lines with Prep; Cold-Chain Delivery / Local Port Pickup toggle; recipient, barangay select, landmark; map box; date + time slot; COD / GCash-Maya cards; Order Summary with the "actual weight may vary" agreement and Place Pre-Order | The agreement checkbox is enforced by the server (`agree_terms`). GCash/Maya is a labelled sandbox. A platform fee was **not** added because the proposal has none |
| 6 | Consumer order tracking | `order.php`, `orders.php` | `06a`, `06b` | "Track Your Pre-Order" with ISD order ID and status chip; 5-step Delivery Progress; Order Items Summary with prep and payment; Delivery Details with route map; Partner Details (seller + assigned rider, Call/Message); Need Help panel | Order IDs follow `ISD-YYYY-####` |
| 7 | Seller dashboard | `seller.php`, `partials/seller-listings.php`, `partials/line-chart.php` | `07a`–`07g` | Profile card + sidebar (Dashboard, Product Listings, Incoming Orders, Delivery Logistics, Sales Summary, Notifications & Help, Settings); greeting; Add Catch Listing / Quick Update Availability; orange attention banner; 4 stat cards; Weekly Sales Trend; Action Items; listings table (Edit / Update Qty); incoming pre-orders table | Chart values are completed-order totals for the last 7 days |
| 8 | Delivery Personnel Dashboard | `delivery.php` | `08a`–`08d` | Rider card with Online status, availability select and vehicle; sidebar (Today's Deliveries, Assigned Orders, Route Map View, Completed Deliveries, Notifications); 4 stat cards; Active Routes cards; Interactive Route Map; Currently Selected Order with instructions, contents and dispatch buttons | Live map uses Leaflet/OpenStreetMap when online; an illustrated route is shown offline |
| 9 | Administrator Dashboard | `admin.php`, `partials/bar-chart.php` | `09a`–`09k` | Platform Host card; sidebar (System Overview, User Management, Seller Verification, Product Moderation, Order Monitoring, Delivery Logistics, Financial Reports, System Settings); range select + Export Audit; System Alerts; 5 stat cards; Monthly Sales Activity; Seller Verifications with Approve; Recent Platform Activity Audit Log with status chips | Export Audit downloads the audit log as CSV |
| 10 | Notifications & Support Center | `notifications.php`, `help.php`, `partials/faq.php` | `10`, `11` | Notifications list with "N New" badge, Mark All as Read, icons, unread dots and Track Order links; Community Announcements; FAQ accordion; Contact Support Desk (Concern Category, Order Number, Subject, Description, Email/SMS preferred contact, Submit Support Ticket); support hours | Category, order number and preferred contact are stored (`support_requests.category`, `preferred_contact`, `order_id`). The support page shows a short FAQ; the full list is on the Help Center |

### Supporting pages (not among the ten; styled to match)

| Page | View | Screenshot | Why it exists |
|---|---|---|---|
| Become a Seller | `register-seller.php` | `02c` | "Become a Seller" button |
| Sandbox payment | `pay.php` | — (opened from an online order) | Simulated payment gateway page, clearly labelled |
| Profile & security | `profile.php` | `12` | Profile, password change, API tokens for Postman |
| Help Center | `help.php` | `11` | Footer links (`#preordering`, `#delivery`, `#pricing`, `#account`, `#training`, `#logistics`) |
| Error pages (403/404/500) | `error.php` | — | Safe error handling |

### UI states on every screen

Loading (button spinners), empty states, success toasts and flash messages, inline validation errors, confirmation dialogs for destructive actions, and disabled states.

## Re-checking against Figma

1. Open each frame in Dev Mode and compare it with the matching file in `docs/screenshots/`.
2. Colour, font and radius differences: edit the `:root` block in `assets/css/app.css`.
3. Layout differences: edit the view file listed above.
4. Re-run `python tests/screenshots.py http://localhost/isdadiretso` to refresh the screenshots.
