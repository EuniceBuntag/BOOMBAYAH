<?php
/**
 * File: controllers/web/PageController.php
 * Prepares data for each web page and renders its view. Page access was
 * already checked by WebMiddleware; record ownership is checked again by
 * the services (e.g. OrderService::view).
 */
declare(strict_types=1);

final class PageController
{
    public const PAGES = [
        'home' => 'home', 'login' => 'login', 'register' => 'register', 'register-seller' => 'registerSeller', 'register-rider' => 'registerRider',
        'help' => 'help', 'catalog' => 'catalog', 'product' => 'product', 'cart' => 'cart', 'orders' => 'orders',
        'order' => 'order', 'pay' => 'pay', 'pay-return' => 'payReturn', 'seller' => 'seller', 'delivery' => 'delivery',
        'admin' => 'admin', 'notifications' => 'notifications', 'profile' => 'profile', 'forbidden' => 'forbidden',
    ];

    public function handle(string $page): void
    {
        $method = self::PAGES[$page] ?? null;
        if (!$method) {
            http_response_code(404);
            View::render('error', ['title' => 'Page not found', 'code' => 404, 'message' => 'The page you are looking for does not exist.']);
            return;
        }
        $this->$method();
    }

    private function user(): ?array
    {
        return Auth::user();
    }

    // ------------------------------------------------------------- public
    private function home(): void
    {
        $products = new ProductService();
        View::render('home', [
            'title' => 'Fresh seafood direct from fisherfolk',
            'featured' => $products->catalog(['availability' => 'available', 'sort' => 'date'], 1, 8)['items'],
            'categories' => (new CategoryRepository())->all(),
            'stats' => (new ReportRepository())->totals(),
        ]);
    }

    private function login(): void
    {
        View::render('login', ['title' => 'Log in'], 'auth');
    }

    private function register(): void
    {
        View::render('login', ['title' => 'Create an account', 'authTab' => 'register'], 'auth');
    }

    private function registerSeller(): void
    {
        View::render('register-seller', ['title' => 'Become a seller'], 'auth');
    }

    private function registerRider(): void
    {
        View::render('register-rider', ['title' => 'Become a rider'], 'auth');
    }

    private function help(): void
    {
        View::render('help', ['title' => 'Help & support']);
    }

    private function catalog(): void
    {
        $filters = [];
        foreach (['search', 'category_id', 'min_price', 'max_price', 'available_on', 'seller_id', 'availability', 'fulfillment', 'sort'] as $k) {
            $v = trim((string) ($_GET[$k] ?? ''));
            if ($v !== '') {
                $filters[$k] = $v;
            }
        }
        $result = (new ProductService())->catalog($filters, max(1, (int) ($_GET['p'] ?? 1)), 12);
        View::render('catalog', [
            'title' => 'Browse seafood',
            'filters' => $filters,
            'result' => $result,
            'categories' => (new CategoryRepository())->all(),
            'sellers' => (new UserRepository())->sellers(),
        ]);
    }

    private function product(): void
    {
        $product = (new ProductService())->details((int) ($_GET['id'] ?? 0), $this->user());
        $related = (new ProductService())->catalog(['seller_id' => $product['seller_id'], 'availability' => 'available'], 1, 4)['items'];
        $related = array_values(array_filter($related, fn ($c) => (int) $c->data()['id'] !== (int) $product['id']));
        View::render('product', ['title' => $product['name'], 'product' => $product, 'related' => array_slice($related, 0, 3)]);
    }

    // ------------------------------------------------------------- consumer
    private function cart(): void
    {
        $u = $this->user();
        $cart = (new CartService())->get((int) $u['id']);
        View::render('cart', [
            'title' => 'Cart & checkout', 'useMap' => true, 'cart' => $cart,
            'profile' => (new UserRepository())->consumerProfile((int) $u['id']),
            'dates' => CheckoutService::allowedDates($cart['items']),
            'slots' => Settings::timeSlots(),
        ]);
    }

    private function orders(): void
    {
        $status = $_GET['status'] ?? '';
        $map = ['active' => 'pending,seller_confirmed,preparing,ready_for_pickup,out_for_delivery', 'completed' => 'completed', 'cancelled' => 'cancelled,seller_rejected'];
        View::render('orders', [
            'title' => 'My orders', 'status' => $status,
            'orders' => (new OrderService())->listFor($this->user(), ['status' => $map[$status] ?? null]),
        ]);
    }

    private function order(): void
    {
        $u = $this->user();
        $order = (new OrderService())->view($u, (int) ($_GET['id'] ?? 0));
        $extra = ['title' => 'Order ' . $order['order_number'], 'order' => $order, 'useMap' => $order['fulfillment_type'] === 'delivery'];
        if ($u['role'] === 'admin') {
            $extra['riders'] = (new UserRepository())->deliveryPersonnel();
        }
        View::render('order', $extra, $u['role'] === 'customer' ? 'main' : 'dashboard');
    }

    private function pay(): void
    {
        $session = (new PaymentService())->sandboxSession($this->user(), (string) ($_GET['ref'] ?? ''));
        View::render('pay', ['title' => 'Sandbox payment'] + $session);
    }

    private function payReturn(): void
    {
        $orderId = (int) ($_GET['order'] ?? 0);
        $payment = (new PaymentService())->syncFromProvider($this->user(), $orderId);
        Session::flash(($payment['status'] ?? '') === 'paid' ? 'success' : 'info',
            ($payment['status'] ?? '') === 'paid' ? 'Payment confirmed by the provider.' : 'Payment is still pending confirmation.');
        header('Location: ' . url('order', ['id' => $orderId]));
        exit;
    }

    // ------------------------------------------------------------- seller
    private function seller(): void
    {
        $u = $this->user();
        $sid = (int) $u['id'];
        $tab = in_array($_GET['tab'] ?? '', ['products', 'orders', 'logistics', 'sales', 'profile'], true) ? $_GET['tab'] : 'overview';
        $orders = new OrderService();
        $reports = new ReportRepository();
        $counts = (new OrderRepository())->countByStatus(['seller_id' => $sid]);
        $data = [
            'title' => 'Seller dashboard', 'tab' => $tab, 'counts' => $counts,
            'profile' => (new UserRepository())->sellerProfile($sid),
            'categories' => (new CategoryRepository())->all(),
            'sideCounts' => ['seller:orders' => $counts['pending'] ?? 0],
        ];
        if (in_array($tab, ['overview', 'products'], true)) {
            $data['products'] = (new ProductService())->forSeller($sid, $tab === 'products' ? ($_GET['status'] ?? null) : null);
        }
        if ($tab === 'overview') {
            $today = $reports->sellerScheduledValue($sid, date('Y-m-d'));
            $yesterday = $reports->sellerScheduledValue($sid, date('Y-m-d', strtotime('-1 day')));
            $daily = array_column($reports->dailySales(date('Y-m-d', strtotime('-6 days')), date('Y-m-d'), $sid), null, 'day');
            $trend = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $trend[] = ['label' => date('D', strtotime($d)), 'value' => (float) ($daily[$d]['sales'] ?? 0)];
            }
            $data += [
                'today' => $today, 'yesterday' => $yesterday, 'trend' => $trend,
                'orders' => $orders->listFor($u, ['status' => 'pending'], 5),
            ];
        }
        if ($tab === 'orders') {
            $data['statusFilter'] = (string) ($_GET['status'] ?? '');
            $data['orders'] = $orders->listFor($u, ['status' => $data['statusFilter'], 'search' => $_GET['search'] ?? null], 100);
        }
        if ($tab === 'logistics') {
            $data['orders'] = $orders->listFor($u, ['fulfillment_type' => 'delivery', 'status' => 'seller_confirmed,preparing,ready_for_pickup,out_for_delivery,completed'], 60);
        }
        if ($tab === 'sales') {
            $data['report'] = (new ReportService())->full($_GET['from'] ?? date('Y-m-01'), $_GET['to'] ?? date('Y-m-d'), $sid);
        }
        View::render('seller', $data, 'dashboard');
    }

    // ------------------------------------------------------------- delivery
    private function delivery(): void
    {
        $u = $this->user();
        $tab = in_array($_GET['tab'] ?? '', ['assigned', 'map', 'history'], true) ? $_GET['tab'] : 'today';
        $repo = new DeliveryRepository();
        $pid = (int) $repo->personnelIdForUser((int) $u['id']);
        $service = new DeliveryService();
        $active = $service->listFor($u, 'active');
        $selected = null;
        foreach ($active as $d) {
            if ((int) $d['id'] === (int) ($_GET['d'] ?? 0)) {
                $selected = $d;
            }
        }
        $selected ??= $active[0] ?? null;
        $db = Database::connection();
        $q = fn ($sql) => (int) (function () use ($db, $sql, $pid) { $st = $db->prepare($sql); $st->execute([$pid]); return $st->fetchColumn(); })();
        $stats = [
            'today' => $q("SELECT COUNT(*) FROM delivery_details WHERE assigned_personnel_id = ? AND scheduled_date = CURDATE()"),
            'transit' => $q("SELECT COUNT(*) FROM delivery_details WHERE assigned_personnel_id = ? AND status IN ('picked_up','out_for_delivery')"),
            'completed' => $q("SELECT COUNT(*) FROM delivery_details WHERE assigned_personnel_id = ? AND status = 'delivered' AND DATE(delivered_at) = CURDATE()"),
            'completed_all' => $q("SELECT COUNT(*) FROM delivery_details WHERE assigned_personnel_id = ? AND status = 'delivered'"),
            'issues' => $q("SELECT COUNT(*) FROM delivery_details WHERE assigned_personnel_id = ? AND status = 'failed'"),
        ];
        View::render('delivery', [
            'title' => 'Delivery dashboard', 'tab' => $tab, 'useMap' => true, 'active' => $active, 'selected' => $selected,
            'history' => $tab === 'history' ? $service->listFor($u, 'history') : [],
            'stats' => $stats,
            'sideCounts' => ['delivery:' => count($active), 'delivery:assigned' => $active ? '~' . count($active) : 0],
        ], 'dashboard');
    }

    // ------------------------------------------------------------- admin
    private function admin(): void
    {
        $tab = $_GET['tab'] ?? 'overview';
        $tabs = ['overview', 'users', 'verification', 'riders', 'products', 'orders', 'deliveries', 'reports', 'support', 'logs', 'settings'];
        $tab = in_array($tab, $tabs, true) ? $tab : 'overview';
        $u = $this->user();
        $reports = new ReportService();
        $totals = $reports->totals();
        $data = [
            'title' => 'Administrator dashboard', 'tab' => $tab, 'totals' => $totals,
            'sideCounts' => [
                'admin:verification' => $totals['pending_sellers'] ?? 0,
                'admin:riders' => (new UserRepository())->countPendingRiders(),
                'admin:products' => $totals['products_pending'] ?? 0,
                'admin:deliveries' => $totals['unassigned_deliveries'] ?? 0,
                'admin:support' => (new SupportRepository())->countOpen(),
            ],
        ];
        $q = fn ($k) => isset($_GET[$k]) && $_GET[$k] !== '' ? (string) $_GET[$k] : null;
        switch ($tab) {
            case 'overview':
                $range = in_array((int) ($_GET['range'] ?? 30), [7, 30, 90, 365], true) ? (int) ($_GET['range'] ?? 30) : 30;
                $rr = new ReportRepository();
                $data['range'] = $range;
                $data['stats'] = $rr->adminStats($range);
                $data['monthly'] = $rr->monthlySales(6);
                $data['pendingSellers'] = (new UserRepository())->list(['role' => 'seller', 'status' => 'pending'], 5);
                $data['logs'] = (new AuditLogRepository())->list([], 7);
                $w = IntegrationFactory::weather();
                $data['weather'] = $w->current(Settings::float('weather_lat', 6.9551), Settings::float('weather_lng', 126.2166));
                $data['weatherProvider'] = $w->name();
                break;
            case 'users':
                $data['users'] = (new UserRepository())->list(['role' => $q('role'), 'status' => $q('status'), 'search' => $q('search')]);
                break;
            case 'verification':
                $users = new UserRepository();
                $data['users'] = array_merge($users->list(['role' => 'seller']), $users->list(['role' => 'delivery', 'status' => 'pending']));
                break;
            case 'riders':
                $status = in_array($q('status'), ['pending', 'verified', 'rejected', 'all'], true) ? $q('status') : 'pending';
                $data['status'] = $status;
                $data['applications'] = (new UserRepository())->riderApplications($status);
                break;
            case 'products':
                $data['products'] = (new ProductService())->adminList(['status' => $q('status'), 'search' => $q('search')]);
                $data['categories'] = (new CategoryRepository())->all(false);
                break;
            case 'orders':
                $data['orders'] = (new OrderService())->listFor($u, ['status' => $q('status'), 'search' => $q('search'),
                    'fulfillment_type' => $q('fulfillment_type'), 'from' => $q('from'), 'to' => $q('to')], 200);
                break;
            case 'deliveries':
                $group = in_array($q('group'), ['unassigned', 'active', 'history', 'all'], true) ? $q('group') : 'unassigned';
                $data['group'] = $group;
                $data['deliveries'] = (new DeliveryService())->listFor($u, $group);
                $data['riders'] = (new UserRepository())->deliveryPersonnel();
                break;
            case 'reports':
                $data['report'] = $reports->full($q('from'), $q('to'));
                break;
            case 'support':
                $data['requests'] = (new SupportService())->listFor($u, $q('status'));
                if ($q('id')) {
                    $data['ticket'] = (new SupportService())->view($u, (int) $q('id'));
                }
                break;
            case 'logs':
                $data['logs'] = (new AuditLogRepository())->list(['entity_type' => $q('entity_type'), 'search' => $q('search')], 200);
                break;
            case 'settings':
                $data['settings'] = array_column((new SettingsRepository())->all(), null, 'setting_key');
                $data['integrations'] = IntegrationFactory::status(($_GET['probe'] ?? '') === '1');
                $weatherRow = null;
                foreach ($data['integrations'] as $row) {
                    if ($row['service'] === 'Weather advisory') {
                        $weatherRow = $row;
                        break;
                    }
                }
                $data['weather'] = $weatherRow['weather'] ?? null;
                $data['weatherStatus'] = $weatherRow['status'] ?? 'not_configured';
                $data['weatherError'] = $weatherRow['error'] ?? null;
                $data['weatherProvider'] = $weatherRow['adapter'] ?? 'not-configured';
                $data['announcements'] = (new NotificationRepository())->recentAnnouncements();
                break;
        }
        if ($tab === 'reports' && $q('export')) {
            $reports->csv((string) $q('export'), $q('from'), $q('to'));
        }
        if ($tab === 'logs' && $q('export') === 'audit') {
            $reports->auditCsv((new AuditLogRepository())->list(['entity_type' => $q('entity_type'), 'search' => $q('search')], 5000));
        }
        View::render('admin', $data, 'dashboard');
    }

    // ------------------------------------------------------------- shared
    private function notifications(): void
    {
        $u = $this->user();
        $tab = in_array($_GET['tab'] ?? '', ['support', 'faq'], true) ? $_GET['tab'] : 'notifications';
        $filter = in_array($_GET['filter'] ?? '', ['unread', 'read'], true) ? $_GET['filter'] : 'all';
        $support = new SupportService();
        $data = [
            'title' => 'Notifications & support', 'tab' => $tab, 'filter' => $filter,
            'notifications' => (new NotificationService())->list((int) $u['id'], $filter),
            'requests' => $support->listFor($u),
            'myOrders' => in_array($u['role'], ['customer', 'seller'], true) ? (new OrderService())->listFor($u, [], 30) : [],
        ];
        if (!empty($_GET['ticket'])) {
            $data['ticket'] = $support->view($u, (int) $_GET['ticket']);
            $data['tab'] = 'support';
        }
        View::render('notifications', $data, $u['role'] === 'customer' ? 'main' : 'dashboard');
    }

    private function profile(): void
    {
        $u = $this->user();
        $repo = new UserRepository();
        View::render('profile', [
            'title' => 'Profile & security', 'useMap' => true,
            'consumer' => $repo->consumerProfile((int) $u['id']),
            'tokens' => $repo->apiTokens((int) $u['id']),
        ], $u['role'] === 'customer' ? 'main' : 'dashboard');
    }

    private function forbidden(): void
    {
        View::render('error', ['title' => 'Access denied', 'code' => 403,
            'message' => 'Your account type does not have access to this page.'],
            $this->user() && $this->user()['role'] !== 'customer' ? 'dashboard' : 'main');
    }
}
