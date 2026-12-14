<?php
/**
 * File: controllers/api/DeliveryApiController.php
 */
declare(strict_types=1);

final class DeliveryApiController extends ApiController
{
    /** GET deliveries?group=active|history|unassigned|all */
    public function index(Request $r, array $p, ?array $u): never
    {
        $group = in_array($r->query('group'), ['active', 'history', 'unassigned', 'all'], true) ? $r->query('group') : 'active';
        $this->ok((new DeliveryService())->listFor($u, $group));
    }

    public function show(Request $r, array $p, ?array $u): never
    {
        $this->ok((new DeliveryService())->find($u, $p['id']));
    }

    public function assign(Request $r, array $p, ?array $u): never
    {
        $this->ok((new DeliveryService())->assign($u, $p['id'], $r->all()), 'Rider assigned.');
    }

    public function update(Request $r, array $p, ?array $u): never
    {
        $d = (new DeliveryService())->updateStatus($u, $p['id'], $r->all());
        $this->ok($d, 'Delivery marked ' . status_label($d['status']) . '.');
    }

    /** POST deliveries/{id}/location  {latitude, longitude, accuracy?} - rider's live GPS fix */
    public function location(Request $r, array $p, ?array $u): never
    {
        $this->ok((new DeliveryService())->shareLocation($u, $p['id'], $r->all()));
    }

    /** GET orders/{id}/tracking - rider position, distance and ETA for the live map */
    public function tracking(Request $r, array $p, ?array $u): never
    {
        $this->ok((new DeliveryService())->tracking($u, $p['id']));
    }

    public function availability(Request $r, array $p, ?array $u): never
    {
        (new DeliveryService())->setAvailability($u, (string) $r->input('availability_status', ''));
        $this->ok(null, 'Availability updated.');
    }

    public function personnel(Request $r, array $p, ?array $u): never
    {
        $this->ok((new UserRepository())->deliveryPersonnel());
    }
}
