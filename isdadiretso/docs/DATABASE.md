# IsdaDiretso – Database Documentation

**DBMS:** MySQL 8.0+ / MariaDB 10.4+ (XAMPP) · **Database:** `isdadiretso` · **Engine:** InnoDB · **Charset:** utf8mb4
**Owner:** Member 2 (Database and ERD) · **Files:** `database/schema.sql`, `database/seed.sql`, `database/generate_demo_orders.php`, `database/erd/`

## 1. Files

| File | Purpose |
|---|---|
| `database/schema.sql` | Creates the database, 25 tables, primary/foreign keys, unique keys, CHECK constraints and indexes. Safe to re-run (drops tables first). |
| `database/seed.sql` | Fictional demo data: roles, 9 users (all roles), profiles, 7 categories, 13 products + images, availability for upcoming dates (relative to the import day), settings, welcome notifications. |
| `database/generate_demo_orders.php` | Optional: 12 days of order history plus 6 live orders created through the real services. Run by `tests/reset_database.php`. |
| `database/erd/isdadiretso_erd.png` / `.pdf` / `.svg` | ERD generated from the live schema by `database/erd/generate_erd.py` (always matches the SQL). |

## 2. Entity Relationship Diagram

![ERD](../database/erd/isdadiretso_erd.png)

Simplified view (renders on GitHub):

```mermaid
erDiagram
    roles ||--o{ users : "has role"
    users ||--o| consumer_profiles : "consumer profile"
    users ||--o| seller_profiles : "seller profile"
    users ||--o| delivery_personnel : "rider profile"
    users ||--o{ api_tokens : owns
    users ||--o{ remember_tokens : owns
    categories ||--o{ products : groups
    users ||--o{ products : "seller lists"
    products ||--o{ product_images : has
    products ||--o{ product_availability : "dated supply"
    users ||--o| carts : has
    carts ||--o{ cart_items : contains
    product_availability ||--o{ cart_items : "reserved date"
    users ||--o{ orders : "customer places"
    users ||--o{ orders : "seller fulfils"
    orders ||--|{ order_items : contains
    product_availability ||--o{ order_items : "stock date"
    orders ||--o{ order_status_history : timeline
    orders ||--|| payments : "paid by"
    orders ||--o| delivery_details : "delivered via"
    delivery_personnel ||--o{ delivery_details : assigned
    users ||--o{ notifications : receives
    users ||--o{ support_requests : opens
    support_requests ||--o{ support_messages : thread
    users ||--o{ audit_logs : performs
```

## 3. Relationships explained

- **Users and roles.** Every account is one row in `users`; `users.role` references `roles.code` (consumer, seller, delivery, admin). Role-specific data lives in one-to-one profile tables (`consumer_profiles`, `seller_profiles`, `delivery_personnel`), each with a UNIQUE `user_id`. This keeps login data in one place and avoids empty columns for roles that do not use them.
- **Catalog.** A seller (`users`) has many `products`; each product belongs to one `categories` row. Images are stored in `product_images` (one marked `is_primary`). Supply is **dated**: `product_availability` holds, per product and date (UNIQUE `product_id, available_date`), the expected quantity, the quantity already reserved by orders, and the pre-order deadline. Remaining stock = `quantity_available − quantity_reserved`; a CHECK constraint keeps reserved ≤ available.
- **Cart.** Each consumer has one `carts` row; `cart_items` point to a product **and** the chosen availability date.
- **Orders.** Checkout creates one `orders` row **per seller** (a mixed cart is split), with `order_items` that snapshot the product name, unit and price at the time of purchase, so later price changes never alter history. `order_status_history` stores every status change (the tracking timeline). Each order has exactly one `payments` row and, for delivery orders, one `delivery_details` row that a rider (`delivery_personnel`) is assigned to.
- **Communication.** `notifications` belong to a user and optionally an order. `support_requests` have a unique reference number and a reply thread in `support_messages`.
- **Accountability.** `audit_logs` records who did what to which record. `system_settings` stores administrator settings (no secrets).
- **Delete rules.** Products, categories and users referenced by orders use `ON DELETE RESTRICT` (they are archived/deactivated instead), so order history is never lost. Child records such as cart items, images and history use `CASCADE`; optional links (assigned rider, notification order) use `SET NULL`.

## 4. Normalization

- **1NF:** atomic columns; repeating data (items, images, availability dates, messages) is in separate tables.
- **2NF/3NF:** non-key columns depend only on their table's key. Role data is split into profile tables; category names live only in `categories`.
- **Deliberate denormalization:** `order_items` copies name/unit/price (historical accuracy), `order_items.seller_id` and `orders.seller_id` speed up seller dashboards, and `orders.total_amount` is stored (checked by automated test TC-120 to equal subtotal + delivery fee).

## 5. Transactions and concurrency

Placing an order runs in **one transaction**: availability rows are locked with `SELECT … FOR UPDATE`, stock and deadlines are re-checked, the order, items, payment and delivery rows are inserted, stock is reserved, the cart is cleared and the timeline/notifications are written. Any failure rolls everything back. Rejecting or cancelling an order releases the reserved quantity in the same transaction (InventoryReleaseObserver).

## 6. Changes compared with the proposal's preliminary schema (pages 30–35)

| Change | Reason |
|---|---|
| Added `roles` table; `users.role` is a foreign key | Master prompt asks for a Roles table; keeps role names consistent. |
| Added `consumer_profiles` | Master prompt lists consumer profiles (landmark, preferred fulfillment). |
| Added `product_images`; removed `products.image_path` | Several images per product without duplicate columns. |
| Added `orders.seller_id`, `contact_name`, `contact_phone` | One order per seller; checkout contact details (proposal screen 5). |
| Added `products.allow_delivery`, `allow_pickup` | Proposal: delivery/pickup options per product and a delivery/pickup filter. |
| Added `seller_profiles.pickup_address/latitude/longitude` | Pickup location and distance-based delivery fees. |
| Added `delivery_details.distance_km`, `attempt_count` | Delivery fee transparency; record unsuccessful attempts. |
| Added `login_attempts` | Login throttling (security checklist). |
| Added `support_messages` | Reply threads for support requests (master prompt "support messages"). |
| Added `system_settings` | Administrator "system settings" feature. |
| Kept `reviews` but no UI | Proposal marks reviews optional / future enhancement. |
| Added `products.allow_preparation`, `fishing_method`, `harvest_location` | Figma *Product Details*: Preparation Options and Catch Information card. |
| Added `cart_items.preparation`, `order_items.preparation`; cart unique key is now (cart, availability, preparation) | Figma: the same catch can be ordered whole and cleaned as separate lines; the seller sees the preparation on each item. |
| Added `support_requests.category`, `preferred_contact` | Figma *Contact Support Desk*: Concern Category and Preferred Contact Method. |
| Order numbers `ISD-YYYY-####` (sequential per year) | Figma order tracking shows IDs such as ISD-2026-0001. |

## 7. Backup and restore

- **phpMyAdmin:** select `isdadiretso` → *Export* → *Quick* → SQL. Restore with *Import*.
- **Command line:** `C:\xampp\mysql\bin\mysqldump -u root isdadiretso > backup.sql`
- **Reset to demo state:** `C:\xampp\php\php.exe tests\reset_database.php`

## 8. Data dictionary

_Generated from `information_schema` with `php tools/generate_data_dictionary.php`. PK = primary key, FK = foreign key, UQ = unique, IDX = indexed._

### `api_tokens`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| user_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| token_name | varchar(100) | no |  |  |  |
| token_hash | char(64) | no | UQ |  |  |
| last_used_at | datetime | yes |  | NULL |  |
| expires_at | datetime | yes |  | NULL |  |
| revoked_at | datetime | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `audit_logs`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| actor_user_id | bigint(20) unsigned | yes | IDX FK | NULL | → users.id |
| action | varchar(100) | no |  |  |  |
| entity_type | varchar(80) | no | IDX |  |  |
| entity_id | bigint(20) unsigned | yes |  | NULL |  |
| metadata | longtext | yes |  | NULL |  |
| ip_address | varchar(45) | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `carts`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| customer_id | bigint(20) unsigned | no | UQ FK |  | → users.id |
| status | enum('active','converted','abandoned') | no |  | 'active' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `cart_items`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| cart_id | bigint(20) unsigned | no | IDX FK |  | → carts.id |
| product_id | bigint(20) unsigned | no | IDX FK |  | → products.id |
| availability_id | bigint(20) unsigned | no | IDX FK |  | → product_availability.id |
| quantity | decimal(10,2) | no |  |  |  |
| unit_price | decimal(12,2) | no |  |  |  |
| preparation | enum('whole','cleaned','sliced') | no |  | 'whole' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `categories`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| name | varchar(100) | no | UQ |  |  |
| description | text | yes |  | NULL |  |
| status | enum('active','archived') | no |  | 'active' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `consumer_profiles`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| user_id | bigint(20) unsigned | no | UQ FK |  | → users.id |
| preferred_fulfillment | enum('delivery','pickup') | no |  | 'delivery' |  |
| landmark | varchar(190) | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `delivery_details`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| order_id | bigint(20) unsigned | no | UQ FK |  | → orders.id |
| address | text | no |  |  |  |
| latitude | decimal(10,7) | yes |  | NULL |  |
| longitude | decimal(10,7) | yes |  | NULL |  |
| distance_km | decimal(8,2) | yes |  | NULL |  |
| delivery_fee | decimal(12,2) | no |  | 0.00 |  |
| assigned_personnel_id | bigint(20) unsigned | yes | IDX FK | NULL | → delivery_personnel.id |
| status | enum('unassigned','assigned','picked_up','out_for_delivery','delivered','failed') | no | IDX | 'unassigned' |  |
| scheduled_date | date | yes |  | NULL |  |
| scheduled_time_start | time | yes |  | NULL |  |
| scheduled_time_end | time | yes |  | NULL |  |
| attempt_count | int(11) | no |  | 0 |  |
| remarks | text | yes |  | NULL |  |
| delivered_at | datetime | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `delivery_personnel`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| user_id | bigint(20) unsigned | no | UQ FK |  | → users.id |
| vehicle_type | varchar(80) | yes |  | NULL |  |
| plate_number | varchar(30) | yes |  | NULL |  |
| availability_status | enum('available','busy','offline') | no |  | 'offline' |  |
| service_area | varchar(190) | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `login_attempts`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| email | varchar(190) | no | IDX |  |  |
| ip_address | varchar(45) | no |  |  |  |
| was_success | tinyint(1) | no |  | 0 |  |
| attempted_at | datetime | no |  | current_timestamp() |  |

### `notifications`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| user_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| order_id | bigint(20) unsigned | yes | IDX FK | NULL | → orders.id |
| notification_type | varchar(60) | no |  |  |  |
| title | varchar(180) | no |  |  |  |
| message | text | no |  |  |  |
| is_read | tinyint(1) | no |  | 0 |  |
| created_at | datetime | no |  | current_timestamp() |  |
| read_at | datetime | yes |  | NULL |  |

### `orders`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| order_number | varchar(30) | no | UQ |  |  |
| customer_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| seller_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| contact_name | varchar(150) | no |  |  |  |
| contact_phone | varchar(30) | no |  |  |  |
| subtotal | decimal(12,2) | no |  | 0.00 |  |
| delivery_fee | decimal(12,2) | no |  | 0.00 |  |
| total_amount | decimal(12,2) | no |  | 0.00 |  |
| fulfillment_type | enum('delivery','pickup') | no |  |  |  |
| preferred_date | date | no |  |  |  |
| preferred_time_start | time | yes |  | NULL |  |
| preferred_time_end | time | yes |  | NULL |  |
| special_instructions | text | yes |  | NULL |  |
| status | enum('pending','seller_confirmed','seller_rejected','preparing','ready_for_pickup','out_for_delivery','completed','cancelled') | no | IDX | 'pending' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `order_items`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| order_id | bigint(20) unsigned | no | IDX FK |  | → orders.id |
| product_id | bigint(20) unsigned | no | IDX FK |  | → products.id |
| availability_id | bigint(20) unsigned | no | IDX FK |  | → product_availability.id |
| seller_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| product_name_snapshot | varchar(150) | no |  |  |  |
| unit_snapshot | varchar(40) | no |  |  |  |
| unit_price | decimal(12,2) | no |  |  |  |
| quantity | decimal(10,2) | no |  |  |  |
| subtotal | decimal(12,2) | no |  |  |  |
| preparation | enum('whole','cleaned','sliced') | no |  | 'whole' |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `order_status_history`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| order_id | bigint(20) unsigned | no | IDX FK |  | → orders.id |
| changed_by | bigint(20) unsigned | yes | IDX FK | NULL | → users.id |
| old_status | varchar(40) | yes |  | NULL |  |
| new_status | varchar(40) | no |  |  |  |
| note | text | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `payments`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| order_id | bigint(20) unsigned | no | UQ FK |  | → orders.id |
| method | enum('cash_on_delivery','cash_pickup','simulated_gateway','online_gateway') | no |  |  |  |
| gateway | varchar(60) | yes |  | NULL |  |
| reference_number | varchar(120) | yes |  | NULL |  |
| amount | decimal(12,2) | no |  |  |  |
| status | enum('pending','paid','failed','refunded') | no | IDX | 'pending' |  |
| paid_at | datetime | yes |  | NULL |  |
| provider_payload | longtext | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `products`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| seller_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| category_id | bigint(20) unsigned | no | IDX FK |  | → categories.id |
| name | varchar(150) | no |  |  |  |
| description | text | yes |  | NULL |  |
| price | decimal(12,2) | no |  |  |  |
| unit | varchar(40) | no |  | 'kg' |  |
| min_order_qty | decimal(10,2) | no |  | 1.00 |  |
| max_order_qty | decimal(10,2) | yes |  | NULL |  |
| allow_delivery | tinyint(1) | no |  | 1 |  |
| allow_pickup | tinyint(1) | no |  | 1 |  |
| allow_preparation | tinyint(1) | no |  | 1 |  |
| fishing_method | varchar(120) | yes |  | NULL |  |
| harvest_location | varchar(150) | yes |  | NULL |  |
| status | enum('active','archived','pending_review') | no |  | 'pending_review' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `product_availability`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| product_id | bigint(20) unsigned | no | IDX FK |  | → products.id |
| available_date | date | no | IDX |  |  |
| quantity_available | decimal(12,2) | no |  | 0.00 |  |
| quantity_reserved | decimal(12,2) | no |  | 0.00 |  |
| preorder_deadline | datetime | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `product_images`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| product_id | bigint(20) unsigned | no | IDX FK |  | → products.id |
| file_path | varchar(255) | no |  |  |  |
| is_primary | tinyint(1) | no |  | 0 |  |
| sort_order | int(11) | no |  | 0 |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `remember_tokens`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| user_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| selector | char(24) | no | UQ |  |  |
| validator_hash | char(64) | no |  |  |  |
| expires_at | datetime | no | IDX |  |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `reviews`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| customer_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| product_id | bigint(20) unsigned | no | IDX FK |  | → products.id |
| order_id | bigint(20) unsigned | no | IDX FK |  | → orders.id |
| rating | tinyint(3) unsigned | no |  |  |  |
| comment | text | yes |  | NULL |  |
| status | enum('visible','hidden','pending') | no |  | 'pending' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `roles`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| code | varchar(20) | no | PK |  |  |
| name | varchar(60) | no |  |  |  |
| description | varchar(255) | yes |  | NULL |  |

### `seller_profiles`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| user_id | bigint(20) unsigned | no | UQ FK |  | → users.id |
| business_name | varchar(150) | no |  |  |  |
| bio | text | yes |  | NULL |  |
| pickup_address | text | yes |  | NULL |  |
| pickup_latitude | decimal(10,7) | yes |  | NULL |  |
| pickup_longitude | decimal(10,7) | yes |  | NULL |  |
| verification_status | enum('pending','verified','rejected') | no |  | 'pending' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `support_messages`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| support_request_id | bigint(20) unsigned | no | IDX FK |  | → support_requests.id |
| sender_id | bigint(20) unsigned | yes | IDX FK | NULL | → users.id |
| message | text | no |  |  |  |
| created_at | datetime | no |  | current_timestamp() |  |

### `support_requests`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| reference_number | varchar(30) | no | UQ |  |  |
| user_id | bigint(20) unsigned | no | IDX FK |  | → users.id |
| order_id | bigint(20) unsigned | yes | IDX FK | NULL | → orders.id |
| category | varchar(40) | no |  | 'general' |  |
| preferred_contact | enum('email','sms') | no |  | 'email' |  |
| subject | varchar(180) | no |  |  |  |
| message | text | no |  |  |  |
| status | enum('open','in_progress','resolved','closed') | no |  | 'open' |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `system_settings`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| setting_key | varchar(80) | no | PK |  |  |
| setting_value | varchar(500) | no |  |  |  |
| description | varchar(255) | yes |  | NULL |  |
| updated_by | bigint(20) unsigned | yes | IDX FK | NULL | → users.id |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |

### `users`

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | no | PK |  | auto_increment |
| full_name | varchar(150) | no |  |  |  |
| email | varchar(190) | no | UQ |  |  |
| password_hash | varchar(255) | no |  |  |  |
| phone | varchar(30) | yes |  | NULL |  |
| address | text | yes |  | NULL |  |
| latitude | decimal(10,7) | yes |  | NULL |  |
| longitude | decimal(10,7) | yes |  | NULL |  |
| role | varchar(20) | no | IDX FK | 'customer' | → roles.code |
| account_status | enum('active','pending','blocked') | no |  | 'active' |  |
| email_verified_at | datetime | yes |  | NULL |  |
| last_login_at | datetime | yes |  | NULL |  |
| created_at | datetime | no |  | current_timestamp() |  |
| updated_at | datetime | no |  | current_timestamp() | on update current_timestamp() |
