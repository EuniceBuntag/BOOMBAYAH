<?php
/**
 * File: controllers/api/AdminApiController.php
 * Administrator-only endpoints (routes are restricted to the admin role).
 */
declare(strict_types=1);

final class AdminApiController extends ApiController
{
    public function summary(Request $r, array $p, ?array $u): never
    {
        $this->ok((new ReportService())->totals());
    }

    /** PATCH admin/riders/{id}/verify  {decision: verified|rejected, reason?} */
    public function verifyRider(Request $r, array $p, ?array $u): never
    {
        $decision = (string) $r->input('decision', '');
        $this->ok((new AdminService())->verifyRider($u, $p['id'], $decision, $r->input('reason')),
            $decision === 'verified' ? 'Rider verified and activated.' : 'Rider application rejected.');
    }

    /** GET admin/riders/{id}/license-photo - streams the private ID image to administrators only. */
    public function riderLicensePhoto(Request $r, array $p, ?array $u): never
    {
        $file = (new AdminService())->riderLicenseFile($u, $p['id']);
        header('Content-Type: ' . ((new finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'image/jpeg'));
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="license.jpg"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    public function users(Request $r, array $p, ?array $u): never
    {
        $this->ok((new UserRepository())->list(['role' => $r->query('role'), 'status' => $r->query('status'), 'search' => $r->query('search')]));
    }

    public function createUser(Request $r, array $p, ?array $u): never
    {
        $this->created((new AdminService())->createUser($u, $r->all()), 'Account created.');
    }

    public function updateUser(Request $r, array $p, ?array $u): never
    {
        $this->ok((new AdminService())->setStatus($u, $p['id'], (string) $r->input('account_status', '')), 'Account updated.');
    }

    public function verifySeller(Request $r, array $p, ?array $u): never
    {
        $decision = (string) $r->input('decision', '');
        $this->ok((new AdminService())->verifySeller($u, $p['id'], $decision),
            $decision === 'verified' ? 'Seller verified and activated.' : 'Seller application rejected.');
    }

    public function products(Request $r, array $p, ?array $u): never
    {
        $this->ok((new ProductService())->adminList(['status' => $r->query('status'), 'search' => $r->query('search')]));
    }

    public function reports(Request $r, array $p, ?array $u): never
    {
        $this->ok((new ReportService())->full($r->query('from'), $r->query('to')));
    }

    public function auditLogs(Request $r, array $p, ?array $u): never
    {
        $this->ok((new AuditLogRepository())->list(['entity_type' => $r->query('entity_type'), 'search' => $r->query('search')]));
    }

    public function settings(Request $r, array $p, ?array $u): never
    {
        $this->ok((new SettingsRepository())->all());
    }

    public function updateSettings(Request $r, array $p, ?array $u): never
    {
        (new AdminService())->updateSettings($u, $r->all());
        $this->ok((new SettingsRepository())->all(), 'Settings saved.');
    }
}
