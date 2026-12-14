# IsdaDiretso – Security Controls

| Control (master prompt §9 / guide §13) | Implementation | File(s) | Test |
|---|---|---|---|
| Password hashing | `password_hash(PASSWORD_DEFAULT)` (bcrypt); `password_verify`; automatic rehash; min 8 chars with letters and digits | `services/AuthService.php`, `core/Validator.php` (`password` rule) | TC-02, TC-04 |
| Generic login errors | Same "Invalid email or password." for unknown e-mail and wrong password; dummy hash verified for unknown e-mails (similar timing) | `AuthService::attempt` | TC-06, TC-07 |
| Login throttling | 5 failures per account or 30 per IP within 15 min → HTTP 429; counter resets after a successful login | `AuthService`, `UserRepository`, `login_attempts` table | TC-09 |
| Secure sessions | `use_strict_mode`, cookie-only, custom name, HttpOnly, SameSite=Lax, Secure when `SESSION_SECURE=true`, ID regenerated at login, 2-hour idle timeout, full destroy on logout | `core/Session.php` | TC-10, TC-126, TC-127 |
| Remember-me cookie | `selector:validator`; DB stores SHA-256 of validator; rotated on every use; all tokens revoked if a wrong validator is used with a valid selector (theft signal) or the password changes | `AuthService` | TC-11 |
| API bearer tokens | 256-bit random, only SHA-256 stored, 30-day expiry, revocable, `last_used_at` tracked | `AuthService`, `UserRepository`, `ApiAuthMiddleware` | TC-112–TC-115 |
| CSRF protection | Per-session token in `<meta>`; required (constant-time compare) on every session-authenticated POST/PATCH/DELETE; rotated at login; bearer-token requests exempt (no cookies) | `core/Csrf.php`, `middleware/ApiAuthMiddleware.php`, `assets/js/app.js` | TC-124, TC-125 |
| Role-based access control | Page level (`RoleFactory` → `allowedPages()` in `WebMiddleware`) **and** endpoint level (access list per route) | `middleware/`, `config/api_routes.php`, `models/roles/` | TC-13–TC-19 |
| Record ownership (server-side) | Services check the owner: consumers only their cart/orders/payments/tickets; sellers only their products/orders; riders only assigned deliveries; other users' records return 404 | `OrderService::canView`, `ProductService::assertCanManage`, `DeliveryService::find`, `CartRepository` (cart-scoped queries), `SupportService::view` | TC-26, TC-41, TC-55, TC-56, TC-69, TC-83, TC-89, TC-96 |
| Valid state changes only | Order/delivery state machines with role checks and required reasons | `states/` | TC-57, TC-59, TC-63, TC-70 |
| SQL injection | PDO with `ATTR_EMULATE_PREPARES=false`; every value bound; column names only from whitelists; ORDER BY from fixed `match` | `repositories/`, `config/Database.php` | TC-34 |
| XSS | Every dynamic value printed through `e()` (`htmlspecialchars`, ENT_QUOTES, UTF-8); JavaScript inserts text with `textContent`; JSON in attributes escaped | `core/helpers.php`, `views/`, `assets/js/app.js` | TC-53, TC-128 |
| Input validation | Server-side rules for every field (type, length, range, format, enum, date, phone); business rules (stock, deadlines, min/max, fulfillment) | `core/Validator.php`, services | TC-04, TC-21, TC-37, TC-44–TC-46 |
| Secure file upload | ≤ 3 MB; MIME detected with `finfo` (not trusted from the browser); JPEG/PNG/WEBP only; `getimagesize` must succeed; image **re-encoded with GD** (removes embedded code/metadata) and resized; random file name; `uploads/.htaccess` blocks script execution | `services/UploadService.php`, `uploads/.htaccess` | TC-29, TC-30 |
| Protected files | Root `.htaccess` blocks source folders, `.env`, `.sql`, `.md`, logs; `storage/` denied; directory listing off | `.htaccess`, `storage/.htaccess` | TC-129 (on Apache) |
| Security headers | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Cache-Control: no-store` on API | `core/View.php`, `core/Response.php`, `.htaccess` | — |
| No sensitive data exposure | Repositories never select `password_hash` except for login; tokens shown once; secrets only in `.env` | `UserRepository` | TC-130 |
| Safe error handling | `display_errors` off unless `APP_DEBUG=true`; errors logged to `storage/logs/php-error.log`; users see friendly messages; DB errors mapped to generic 409/500 | `bootstrap.php`, `core/ApiRouter.php`, `index.php` | TC-109–TC-111 |
| Activity / audit logs | Logins (and failures), registrations, product/availability/category changes, order/delivery/payment events, admin actions, settings changes, token creation; with actor, record, metadata and IP | `services/AuditLogger.php`, `observers/AuditLogObserver.php`, decorator | TC-105 |
| Transactions & integrity | Checkout and status changes in transactions with row locks; FK + CHECK constraints | services, `database/schema.sql` | TC-54, TC-118–TC-123 |
| CSV formula injection | Values starting with `= + - @` are prefixed in exports | `ReportService::csv` | — |
| Payment honesty | Payment marked paid only by real evidence (rider/seller cash record, sandbox approval by the owner, or provider status check) | `PaymentService` | TC-50, TC-82–TC-85 |

## Known limitations (acceptable for a local capstone; fix before real deployment)

- HTTPS is not configured on XAMPP by default → set up TLS and `SESSION_SECURE=true` in production.
- The MySQL `root` user with no password is used locally → create a least-privilege user.
- No e-mail verification or password-reset e-mail flow (would need a real e-mail provider).
- PayMongo webhooks are not implemented; the return page verifies status by calling PayMongo's API instead.
- Rate limiting covers login only.
