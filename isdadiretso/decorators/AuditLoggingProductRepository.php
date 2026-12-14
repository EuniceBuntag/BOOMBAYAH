<?php
/**
 * File: decorators/AuditLoggingProductRepository.php
 *
 * DESIGN PATTERN: Decorator (structural)
 * Wraps any ProductRepositoryInterface and adds audit logging to every write
 * (create, update, status change, image upload) WITHOUT modifying
 * ProductRepository itself. Reads are passed straight through.
 *
 * Used by ProductService:
 *   $repo = new AuditLoggingProductRepository(new ProductRepository(), new AuditLogger());
 */
declare(strict_types=1);

final class AuditLoggingProductRepository implements ProductRepositoryInterface
{
    public function __construct(
        private ProductRepositoryInterface $inner,
        private AuditLogger $audit
    ) {
    }

    public function search(array $filters = [], int $limit = 60, int $offset = 0): array
    {
        return $this->inner->search($filters, $limit, $offset);
    }

    public function count(array $filters = []): int
    {
        return $this->inner->count($filters);
    }

    public function find(int $id): ?array
    {
        return $this->inner->find($id);
    }

    public function images(int $productId): array
    {
        return $this->inner->images($productId);
    }

    public function create(array $data): int
    {
        $id = $this->inner->create($data);
        $this->audit->log('product.created', 'product', $id, ['name' => $data['name'] ?? null, 'price' => $data['price'] ?? null]);
        return $id;
    }

    public function update(int $id, array $data): void
    {
        $before = $this->inner->find($id);
        $this->inner->update($id, $data);
        $changes = [];
        foreach ($data as $k => $v) {
            if ($before && array_key_exists($k, $before) && (string) $before[$k] !== (string) $v) {
                $changes[$k] = ['from' => $before[$k], 'to' => $v];
            }
        }
        $this->audit->log('product.updated', 'product', $id, ['changes' => $changes]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->inner->setStatus($id, $status);
        $this->audit->log('product.status_changed', 'product', $id, ['status' => $status]);
    }

    public function addImage(int $productId, string $path, bool $primary): void
    {
        $this->inner->addImage($productId, $path, $primary);
        $this->audit->log('product.image_uploaded', 'product', $productId, ['file' => basename($path)]);
    }
}
