<?php
/**
 * File: controllers/api/AuthApiController.php
 * POST auth/register, auth/register-seller, auth/login, auth/token, auth/logout
 * GET auth/me, PATCH auth/profile, POST auth/password, GET/POST/DELETE auth/api-tokens
 */
declare(strict_types=1);

final class AuthApiController extends ApiController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function register(Request $r, array $p, ?array $u): never
    {
        $user = $this->auth->registerConsumer($r->all());
        $this->auth->startSession($user);
        $this->created(['user' => $user, 'redirect' => url('catalog'), 'csrf_token' => Csrf::token()], 'Account created. Welcome to IsdaDiretso!');
    }

    public function registerSeller(Request $r, array $p, ?array $u): never
    {
        $user = $this->auth->registerSeller($r->all());
        $this->created(['user' => $user],
            'Application submitted. An administrator will verify your seller account before you can log in.');
    }

    public function registerRider(Request $r, array $p, ?array $u): never
    {
        $user = $this->auth->registerRider($r->all(), $r->file('license_photo'));
        $this->created(['user' => $user],
            'Application submitted. An administrator will check your driver\'s license before you can log in.');
    }

    /** Browser login (session + optional remember-me cookie). */
    public function login(Request $r, array $p, ?array $u): never
    {
        $user = $this->auth->attempt((string) $r->input('email', ''), (string) $r->input('password', ''),
            (bool) $r->input('remember', false), $r->ip());
        $intended = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        $home = url(RoleFactory::make($user['role'])->homePage());
        $redirect = (is_string($intended) && preg_match('#^/[^/]#', $intended) && str_contains($intended, 'index.php')) ? $intended : $home;
        $this->ok(['user' => $user, 'redirect' => $redirect, 'csrf_token' => Csrf::token()], 'Welcome back, ' . $user['full_name'] . '!');
    }

    /** API-client login: returns a bearer token, creates no session. */
    public function token(Request $r, array $p, ?array $u): never
    {
        $user = $this->auth->attempt((string) $r->input('email', ''), (string) $r->input('password', ''), false, $r->ip(), false);
        $token = $this->auth->createApiToken((int) $user['id'], (string) $r->input('token_name', 'Postman'));
        $this->created(['user' => $user, 'token_type' => 'Bearer'] + $token, 'Token created. Send it as "Authorization: Bearer <token>".');
    }

    public function logout(Request $r, array $p, ?array $u): never
    {
        if (Auth::viaToken() && isset($u['token_id'])) {
            (new UserRepository())->revokeApiToken((int) $u['token_id'], (int) $u['id']);
            $this->ok(null, 'API token revoked.');
        }
        $this->auth->logout();
        $this->ok(['redirect' => url('home')], 'You have been logged out.');
    }

    public function me(Request $r, array $p, ?array $u): never
    {
        $repo = new UserRepository();
        $extra = match ($u['role']) {
            'seller'   => ['seller_profile' => $repo->sellerProfile((int) $u['id'])],
            'delivery' => ['delivery_profile' => $repo->deliveryProfile((int) $u['id'])],
            'customer' => ['consumer_profile' => $repo->consumerProfile((int) $u['id'])],
            default    => [],
        };
        unset($u['token_id']);
        $this->ok(['user' => $u] + $extra + ['unread_notifications' => (new NotificationRepository())->unreadCount((int) $u['id'])]);
    }

    public function updateProfile(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->auth->updateProfile((int) $u['id'], $r->all()), 'Profile updated.');
    }

    public function updateSellerProfile(Request $r, array $p, ?array $u): never
    {
        $this->ok((new SellerService())->updateProfile($u, $r->all()), 'Store profile updated.');
    }

    public function changePassword(Request $r, array $p, ?array $u): never
    {
        $this->auth->changePassword((int) $u['id'], $r->all());
        $this->ok(null, 'Password changed. Other "remember me" logins were signed out.');
    }

    public function listTokens(Request $r, array $p, ?array $u): never
    {
        $this->ok((new UserRepository())->apiTokens((int) $u['id']));
    }

    public function createToken(Request $r, array $p, ?array $u): never
    {
        $this->created($this->auth->createApiToken((int) $u['id'], (string) $r->input('token_name', 'Postman')),
            'Copy this token now - it will not be shown again.');
    }

    public function revokeToken(Request $r, array $p, ?array $u): never
    {
        if (!(new UserRepository())->revokeApiToken($p['id'], (int) $u['id'])) {
            throw HttpException::notFound('Token not found or already revoked.');
        }
        $this->ok(null, 'Token revoked.');
    }
}
