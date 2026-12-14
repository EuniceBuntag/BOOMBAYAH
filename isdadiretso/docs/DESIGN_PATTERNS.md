# IsdaDiretso – Design Pattern Implementation

Six patterns covering the three categories (creational, structural, behavioral). Each one is used by a real feature and covered by automated tests; none is an empty class written only to claim the pattern.

| Category | Pattern | Main classes | Feature that depends on it | Tests |
|---|---|---|---|---|
| Creational | **Factory Method** | `factories/RoleFactory.php`, `factories/IntegrationFactory.php`, `factories/StrategyFactory.php` | Role-specific home page, navigation and page permissions; choosing the payment/maps/e-mail/SMS/weather adapter; choosing fee and payment strategies | TC-13–TC-19, TC-102–TC-103, TC-116 |
| Structural | **Adapter** | `adapters/payment/*`, `adapters/maps/*`, `adapters/notification/*`, `adapters/weather/*` | Online payment (sandbox ↔ PayMongo), geocoding & distance (offline ↔ Nominatim ↔ Google), e-mail (log ↔ SendGrid), SMS (log ↔ Twilio), weather (OpenWeather) | TC-81–TC-86, TC-91–TC-92, TC-117 |
| Structural | **Decorator** | `decorators/AuditLoggingProductRepository.php`; `decorators/ProductCard*.php` + badge decorators | Audit log of every product change; catalog badges (Sold out, Low stock, Available tomorrow, Pickup only) | TC-105, TC-25 |
| Behavioral | **Strategy** | `strategies/delivery/*FeeStrategy.php`, `strategies/payment/*Strategy.php` | Delivery fee (distance-based, flat, pickup = free); payment method rules (COD only for delivery, cash-pickup only for pickup, online for both) | TC-43, TC-45, TC-46, TC-102–TC-103 |
| Behavioral | **Observer** | `observers/OrderEventDispatcher.php` + `StatusHistoryObserver`, `InventoryReleaseObserver`, `PaymentRefundObserver`, `InAppNotificationObserver`, `ExternalNotificationObserver`, `AuditLogObserver` | Everything that must happen when an order, delivery or payment changes | TC-52, TC-61, TC-67, TC-79, TC-86, TC-87–TC-92 |
| Behavioral | **State (state machine)** | `states/OrderStateMachine.php`, `states/DeliveryStateMachine.php` | Valid status transitions, which role may make them, and required reasons | TC-57, TC-59, TC-60, TC-63, TC-70, TC-72, TC-73 |

---

## 1. Factory Method (creational)

**Problem:** many places need "the right object for this situation": the right role behaviour for the logged-in user, or the right adapter for the configured provider. Writing `if/else` everywhere would scatter the decision and break when a new provider is added.

**Solution:**

```php
// factories/RoleFactory.php
$role = RoleFactory::make($user['role']);   // ConsumerRole | SellerRole | DeliveryRole | AdminRole
$role->homePage();       // where to go after login
$role->navigation();     // sidebar/top menu
$role->allowedPages();   // used by WebMiddleware to block other pages (403)

// factories/IntegrationFactory.php
$gateway = IntegrationFactory::payment();   // SimulatedPaymentAdapter, or PayMongoAdapter when configured + key present
$maps    = IntegrationFactory::maps();      // OfflineGazetteerAdapter | NominatimAdapter | GoogleMapsAdapter
```

If an administrator selects a real provider but no key exists in `.env`, the factory falls back to the simulated adapter, so the system never breaks and never claims to use a service it cannot reach.

## 2. Adapter (structural)

**Problem:** every provider has a different API (PayMongo Checkout Sessions, SendGrid v3, Twilio Messages, Nominatim, Google Geocoding, OpenWeather). The application should not depend on any of them.

**Solution:** one interface per kind of service; each provider is wrapped in an adapter.

```
PaymentGatewayInterface        → SimulatedPaymentAdapter, PayMongoAdapter
MapsProviderInterface          → OfflineGazetteerAdapter, NominatimAdapter, GoogleMapsAdapter
NotificationChannelInterface   → LogChannelAdapter('email'|'sms'), SendGridEmailAdapter, TwilioSmsAdapter
WeatherProviderInterface       → OpenWeatherAdapter, UnconfiguredWeatherAdapter
```

`DistanceDeliveryFeeStrategy` only calls `$maps->distanceKm(...)`; `PaymentService` only calls `$gateway->createPayment()`, `fetchStatus()`, `refund()`. All provider calls run on the server, so API keys never reach the browser.

## 3. Decorator (structural)

**Example A – audit logging without touching the repository**

```php
// services/ProductService.php
$this->products = new AuditLoggingProductRepository(new ProductRepository(), new AuditLogger());
```

`AuditLoggingProductRepository` implements the same `ProductRepositoryInterface`, forwards every call to the real repository, and adds an `audit_logs` entry (with before/after values) for create, update, status change and image upload. `ProductRepository` contains no logging code.

**Example B – catalog badges**

```php
// decorators/ProductCardFactory.php
new PickupOnlyBadge(new LowStockBadge(new AvailableSoonBadge(new SoldOutBadge(new BaseProductCard($product)))));
```

Each decorator adds at most one badge to `badges()`. The view (`views/partials/product-card.php`) just loops over `$card->badges()`. Adding a "Fresh today" badge means writing one small class, with no change to products or templates.

## 4. Strategy (behavioral)

**Delivery fee** – `DeliveryFeeStrategy::calculate($seller, $location)`

| Strategy | Rule |
|---|---|
| `DistanceDeliveryFeeStrategy` | ₱ base + ₱ per km × estimated road distance (via Maps adapter); rejects addresses beyond the max distance or that cannot be located |
| `FlatDeliveryFeeStrategy` | same fee for every delivery |
| `PickupNoFeeStrategy` | ₱0 |

`StrategyFactory::deliveryFee($fulfillment)` picks the strategy from *Admin → Settings*. Test TC-102/103 switches distance → flat while the system runs and confirms the quote changes.

**Payment method** – `PaymentMethodStrategy::supports($fulfillment)` and `initialRecord($order)`: `CashOnDeliveryStrategy`, `CashOnPickupStrategy`, `OnlineGatewayStrategy` (wraps whatever gateway adapter the factory gives). Every strategy creates the payment as **pending**.

## 5. Observer (behavioral)

```php
$dispatcher = OrderEventDispatcher::default();
$dispatcher->dispatch(new OrderEvent('order.status_changed', $order, 'pending', 'seller_rejected', $userId, 'Rough seas'));
// ...transaction commits...
$dispatcher->flushDeferred();   // e-mail/SMS only after COMMIT
```

| Observer | Reacts to | Effect |
|---|---|---|
| `StatusHistoryObserver` | order created / status changed | adds the row shown in the tracking timeline |
| `InventoryReleaseObserver` | rejected / cancelled | gives reserved quantity back to availability |
| `PaymentRefundObserver` | rejected / cancelled after online payment | asks the payment adapter for a refund, records *refunded* |
| `InAppNotificationObserver` | all events | notifications for consumer, seller, rider, admins |
| `ExternalNotificationObserver` (deferred) | consumer-facing events | e-mail for all; SMS for time-sensitive ones |
| `AuditLogObserver` | all events | audit trail |

`OrderService`, `CheckoutService`, `DeliveryService` and `PaymentService` only dispatch events; adding a new reaction means attaching a new observer.

## 6. State / state machine (behavioral)

`OrderStateMachine::TRANSITIONS` lists, for each status, the allowed next statuses, the roles allowed to make each change, any fulfillment restriction (e.g. *completed* from *ready for pickup* only for pickup orders) and whether a reason is required. Every status change calls `OrderStateMachine::assert(...)` first, so a posted string like `"completed"` is refused unless the move is valid for that user, order type and current status. The same tables drive the UI: `allowedNext()` decides which action buttons appear.

`DeliveryStateMachine` does the same for deliveries and defines `ORDER_EFFECT` (e.g. delivery *picked_up* ⇒ order *out_for_delivery*; *failed* ⇒ order back to *ready_for_pickup*). `DeliveryService` applies that effect through `OrderService::transition()` inside the same transaction.

## Demonstration tips

1. Open `states/OrderStateMachine.php` and show the transition table; in Postman, try `PATCH v1/orders/{id}/status` with `"completed"` on a pending order → 422/403.
2. Reject an order as a seller and show in phpMyAdmin that `quantity_reserved` went down, a timeline row and notifications appeared, and an audit-log row was written (Observer).
3. In *Admin → Settings*, switch the delivery fee strategy to *Flat* and refresh the checkout quote (Strategy + Factory).
4. Show *Admin → Settings → Integration status* (Adapter + Factory, honest "Simulated" labels).
5. Edit a product price and show the before/after values in *Activity Logs* (Decorator).
