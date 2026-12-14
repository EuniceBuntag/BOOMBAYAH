<?php
/**
 * File: controllers/api/ProductApiController.php
 * Products, product availability and categories.
 */
declare(strict_types=1);

final class ProductApiController extends ApiController
{
    private ProductService $service;

    public function __construct()
    {
        $this->service = new ProductService();
    }

    /** GET products?search=&category_id=&min_price=&max_price=&available_on=&seller_id=&availability=&fulfillment=&sort=&page= */
    public function index(Request $r, array $p, ?array $u): never
    {
        $filters = [];
        foreach (['search', 'category_id', 'min_price', 'max_price', 'available_on', 'seller_id', 'availability', 'fulfillment', 'sort'] as $k) {
            $filters[$k] = $r->query($k);
        }
        $result = $this->service->catalog(array_filter($filters, fn ($v) => $v !== null && $v !== ''),
            (int) $r->query('page', 1), min(48, max(1, (int) $r->query('per_page', 12))));
        $result['items'] = array_map(fn (ProductCard $c) => $c->data() + ['badges' => $c->badges()], $result['items']);
        $this->ok($result);
    }

    public function show(Request $r, array $p, ?array $u): never
    {
        $product = $this->service->details($p['id'], $u);
        $product['badges'] = $product['card']->badges();
        unset($product['card']);
        $this->ok($product);
    }

    /** Seller's own listings (all statuses). */
    public function mine(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->service->forSeller((int) $u['id'], $r->query('status')));
    }

    public function store(Request $r, array $p, ?array $u): never
    {
        $this->created($this->service->create($u, $r->all(), $r->file('image')), 'Product submitted for administrator review.');
    }

    public function update(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->service->update($u, $p['id'], $r->all(), $r->file('image')), 'Product updated.');
    }

    public function status(Request $r, array $p, ?array $u): never
    {
        $status = (string) $r->input('status', '');
        $product = $this->service->changeStatus($u, $p['id'], $status);
        $this->ok($product, 'Product is now ' . status_label($product['status']) . '.');
    }

    public function archive(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->service->changeStatus($u, $p['id'], 'archived'), 'Product archived (kept for order history).');
    }

    // --------------- availability
    public function availability(Request $r, array $p, ?array $u): never
    {
        $this->service->details($p['id'], $u); // visibility check
        $this->ok((new AvailabilityRepository())->forProduct($p['id'], !$u || !in_array($u['role'], ['seller', 'admin'], true)));
    }

    public function addAvailability(Request $r, array $p, ?array $u): never
    {
        $this->created($this->service->addAvailability($u, $p['id'], $r->all()), 'Availability added.');
    }

    public function updateAvailability(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->service->updateAvailability($u, $p['id'], $r->all()), 'Availability updated.');
    }

    public function deleteAvailability(Request $r, array $p, ?array $u): never
    {
        $this->service->deleteAvailability($u, $p['id']);
        $this->ok(null, 'Availability removed.');
    }

    // --------------- categories
    public function categories(Request $r, array $p, ?array $u): never
    {
        $all = $u && $u['role'] === 'admin' && $r->query('all') === '1';
        $this->ok((new CategoryRepository())->all(!$all));
    }

    public function storeCategory(Request $r, array $p, ?array $u): never
    {
        $this->created($this->service->saveCategory($r->all()), 'Category created.');
    }

    public function updateCategory(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->service->saveCategory($r->all(), $p['id']), 'Category updated.');
    }

    public function archiveCategory(Request $r, array $p, ?array $u): never
    {
        $this->ok($this->service->saveCategory(['status' => 'archived'], $p['id']), 'Category archived.');
    }
}
