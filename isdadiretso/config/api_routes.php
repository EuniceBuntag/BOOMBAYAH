<?php
/**
 * File: config/api_routes.php
 * Every API endpoint in one place. Base URL:
 *   http://localhost/isdadiretso/api/index.php/v1/<path>
 * (or http://localhost/isdadiretso/api/v1/<path> when mod_rewrite is on)
 *
 * Access: 'public' | 'auth' | [roles...]
 */
declare(strict_types=1);

$S = 'seller';
$A = 'admin';
$C = 'customer';
$D = 'delivery';

return (new ApiRouter())
    // ---- Authentication & profile
    ->add('POST',   'v1/auth/register',          [AuthApiController::class, 'register'], 'public')
    ->add('POST',   'v1/auth/register-seller',   [AuthApiController::class, 'registerSeller'], 'public')
    ->add('POST',   'v1/auth/register-rider',    [AuthApiController::class, 'registerRider'], 'public')
    ->add('POST',   'v1/auth/login',             [AuthApiController::class, 'login'], 'public')
    ->add('POST',   'v1/auth/token',             [AuthApiController::class, 'token'], 'public', false)
    ->add('POST',   'v1/auth/logout',            [AuthApiController::class, 'logout'], 'auth')
    ->add('GET',    'v1/auth/me',                [AuthApiController::class, 'me'], 'auth')
    ->add('PATCH',  'v1/auth/profile',           [AuthApiController::class, 'updateProfile'], 'auth')
    ->add('PATCH',  'v1/auth/seller-profile',    [AuthApiController::class, 'updateSellerProfile'], [$S])
    ->add('POST',   'v1/auth/password',          [AuthApiController::class, 'changePassword'], 'auth')
    ->add('GET',    'v1/auth/api-tokens',        [AuthApiController::class, 'listTokens'], 'auth')
    ->add('POST',   'v1/auth/api-tokens',        [AuthApiController::class, 'createToken'], 'auth')
    ->add('DELETE', 'v1/auth/api-tokens/{id}',   [AuthApiController::class, 'revokeToken'], 'auth')

    // ---- Categories
    ->add('GET',    'v1/categories',             [ProductApiController::class, 'categories'], 'public')
    ->add('POST',   'v1/categories',             [ProductApiController::class, 'storeCategory'], [$A])
    ->add('PATCH',  'v1/categories/{id}',        [ProductApiController::class, 'updateCategory'], [$A])
    ->add('DELETE', 'v1/categories/{id}',        [ProductApiController::class, 'archiveCategory'], [$A])

    // ---- Products & availability
    ->add('GET',    'v1/products',               [ProductApiController::class, 'index'], 'public')
    ->add('GET',    'v1/products/mine',          [ProductApiController::class, 'mine'], [$S])
    ->add('GET',    'v1/products/{id}',          [ProductApiController::class, 'show'], 'public')
    ->add('POST',   'v1/products',               [ProductApiController::class, 'store'], [$S])
    ->add('PATCH',  'v1/products/{id}',          [ProductApiController::class, 'update'], [$S, $A])
    ->add('POST',   'v1/products/{id}',          [ProductApiController::class, 'update'], [$S, $A]) // multipart (image)
    ->add('PATCH',  'v1/products/{id}/status',   [ProductApiController::class, 'status'], [$S, $A])
    ->add('DELETE', 'v1/products/{id}',          [ProductApiController::class, 'archive'], [$S, $A])
    ->add('GET',    'v1/products/{id}/availability', [ProductApiController::class, 'availability'], 'public')
    ->add('POST',   'v1/products/{id}/availability', [ProductApiController::class, 'addAvailability'], [$S, $A])
    ->add('PATCH',  'v1/availability/{id}',      [ProductApiController::class, 'updateAvailability'], [$S, $A])
    ->add('DELETE', 'v1/availability/{id}',      [ProductApiController::class, 'deleteAvailability'], [$S, $A])

    // ---- Cart & checkout (consumer)
    ->add('GET',    'v1/cart',                   [OrderApiController::class, 'cart'], [$C])
    ->add('POST',   'v1/cart/items',             [OrderApiController::class, 'addToCart'], [$C])
    ->add('PATCH',  'v1/cart/items/{id}',        [OrderApiController::class, 'updateCartItem'], [$C])
    ->add('DELETE', 'v1/cart/items/{id}',        [OrderApiController::class, 'removeCartItem'], [$C])
    ->add('POST',   'v1/checkout/quote',         [OrderApiController::class, 'quote'], [$C])

    // ---- Orders
    ->add('POST',   'v1/orders',                 [OrderApiController::class, 'store'], [$C])
    ->add('GET',    'v1/orders',                 [OrderApiController::class, 'index'], [$C, $S, $A])
    ->add('GET',    'v1/orders/{id}',            [OrderApiController::class, 'show'], 'auth')
    ->add('PATCH',  'v1/orders/{id}/status',     [OrderApiController::class, 'updateStatus'], [$S, $A, $C])
    ->add('POST',   'v1/orders/{id}/cancel',     [OrderApiController::class, 'cancel'], [$C, $A])

    // ---- Payments
    ->add('POST',   'v1/orders/{id}/payment',    [OrderApiController::class, 'startPayment'], [$C])
    ->add('POST',   'v1/payments/sandbox',       [OrderApiController::class, 'sandboxComplete'], [$C])
    ->add('PATCH',  'v1/orders/{id}/payment',    [OrderApiController::class, 'adminPayment'], [$A])

    // ---- Deliveries
    ->add('GET',    'v1/deliveries',             [DeliveryApiController::class, 'index'], [$D, $A])
    ->add('GET',    'v1/deliveries/{id}',        [DeliveryApiController::class, 'show'], [$D, $A])
    ->add('PATCH',  'v1/deliveries/{id}',        [DeliveryApiController::class, 'update'], [$D, $A])
    ->add('POST',   'v1/orders/{id}/delivery',   [DeliveryApiController::class, 'assign'], [$A])
    ->add('POST',   'v1/deliveries/{id}/location', [DeliveryApiController::class, 'location'], [$D])
    ->add('GET',    'v1/orders/{id}/tracking',   [DeliveryApiController::class, 'tracking'], 'auth')
    ->add('PATCH',  'v1/delivery/availability',  [DeliveryApiController::class, 'availability'], [$D])
    ->add('GET',    'v1/delivery-personnel',     [DeliveryApiController::class, 'personnel'], [$A])

    // ---- Notifications & support
    ->add('GET',    'v1/notifications',          [CommunicationApiController::class, 'notifications'], 'auth')
    ->add('PATCH',  'v1/notifications/{id}/read',[CommunicationApiController::class, 'markRead'], 'auth')
    ->add('POST',   'v1/notifications/read-all', [CommunicationApiController::class, 'markAllRead'], 'auth')
    ->add('DELETE', 'v1/notifications/{id}',     [CommunicationApiController::class, 'deleteNotification'], 'auth')
    ->add('POST',   'v1/notifications',          [CommunicationApiController::class, 'announce'], [$A])
    ->add('GET',    'v1/support-requests',       [CommunicationApiController::class, 'supportIndex'], 'auth')
    ->add('POST',   'v1/support-requests',       [CommunicationApiController::class, 'supportStore'], 'auth')
    ->add('GET',    'v1/support-requests/{id}',  [CommunicationApiController::class, 'supportShow'], 'auth')
    ->add('POST',   'v1/support-requests/{id}/messages', [CommunicationApiController::class, 'supportReply'], 'auth')
    ->add('PATCH',  'v1/support-requests/{id}',  [CommunicationApiController::class, 'supportStatus'], 'auth')

    // ---- Administration
    ->add('GET',    'v1/admin/summary',          [AdminApiController::class, 'summary'], [$A])
    ->add('GET',    'v1/admin/users',            [AdminApiController::class, 'users'], [$A])
    ->add('POST',   'v1/admin/users',            [AdminApiController::class, 'createUser'], [$A])
    ->add('PATCH',  'v1/admin/users/{id}',       [AdminApiController::class, 'updateUser'], [$A])
    ->add('PATCH',  'v1/admin/sellers/{id}/verify', [AdminApiController::class, 'verifySeller'], [$A])
    ->add('PATCH',  'v1/admin/riders/{id}/verify',  [AdminApiController::class, 'verifyRider'], [$A])
    ->add('GET',    'v1/admin/riders/{id}/license-photo', [AdminApiController::class, 'riderLicensePhoto'], [$A])
    ->add('GET',    'v1/admin/products',         [AdminApiController::class, 'products'], [$A])
    ->add('GET',    'v1/admin/reports',          [AdminApiController::class, 'reports'], [$A])
    ->add('GET',    'v1/admin/audit-logs',       [AdminApiController::class, 'auditLogs'], [$A])
    ->add('GET',    'v1/admin/settings',         [AdminApiController::class, 'settings'], [$A])
    ->add('PATCH',  'v1/admin/settings',         [AdminApiController::class, 'updateSettings'], [$A])

    // ---- External integrations (server-side adapters)
    ->add('GET',    'v1/integrations/status',    [IntegrationApiController::class, 'status'], [$A])
    ->add('GET',    'v1/integrations/geocode',   [IntegrationApiController::class, 'geocode'], 'auth')
    ->add('GET',    'v1/integrations/weather',   [IntegrationApiController::class, 'weather'], 'auth');
