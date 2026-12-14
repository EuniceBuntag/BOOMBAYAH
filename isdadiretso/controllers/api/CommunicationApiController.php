<?php
/**
 * File: controllers/api/CommunicationApiController.php
 * Notifications, announcements and support requests.
 */
declare(strict_types=1);

final class CommunicationApiController extends ApiController
{
    public function notifications(Request $r, array $p, ?array $u): never
    {
        $filter = in_array($r->query('filter'), ['unread', 'read'], true) ? $r->query('filter') : 'all';
        $this->ok((new NotificationService())->list((int) $u['id'], $filter));
    }

    public function markRead(Request $r, array $p, ?array $u): never
    {
        (new NotificationService())->markRead((int) $u['id'], $p['id']);
        $this->ok(['unread' => (new NotificationRepository())->unreadCount((int) $u['id'])], 'Marked as read.');
    }

    public function markAllRead(Request $r, array $p, ?array $u): never
    {
        $n = (new NotificationService())->markAllRead((int) $u['id']);
        $this->ok(['updated' => $n, 'unread' => 0], "$n notification(s) marked as read.");
    }

    public function deleteNotification(Request $r, array $p, ?array $u): never
    {
        (new NotificationService())->delete((int) $u['id'], $p['id']);
        $this->ok(['unread' => (new NotificationRepository())->unreadCount((int) $u['id'])], 'Notification deleted.');
    }

    public function announce(Request $r, array $p, ?array $u): never
    {
        $n = (new NotificationService())->announce($u, $r->all());
        $this->created(['recipients' => $n], "Announcement sent to $n user(s).");
    }

    // --------------- support
    public function supportIndex(Request $r, array $p, ?array $u): never
    {
        $status = in_array($r->query('status'), ['open', 'in_progress', 'resolved', 'closed'], true) ? $r->query('status') : null;
        $this->ok((new SupportService())->listFor($u, $status));
    }

    public function supportStore(Request $r, array $p, ?array $u): never
    {
        $req = (new SupportService())->create($u, $r->all());
        $this->created($req, 'Request submitted. Your reference number is ' . $req['reference_number'] . '.');
    }

    public function supportShow(Request $r, array $p, ?array $u): never
    {
        $this->ok((new SupportService())->view($u, $p['id']));
    }

    public function supportReply(Request $r, array $p, ?array $u): never
    {
        $this->created((new SupportService())->reply($u, $p['id'], $r->all()), 'Reply sent.');
    }

    public function supportStatus(Request $r, array $p, ?array $u): never
    {
        $this->ok((new SupportService())->setStatus($u, $p['id'], (string) $r->input('status', '')), 'Request updated.');
    }
}
