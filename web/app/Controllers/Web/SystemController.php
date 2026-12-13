<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\BackupService;
use App\Services\NotificationService;
use App\Services\SyncService;

final class SystemController extends Controller
{
    public function notifications(Request $request): never
    {
        $bizId = Auth::businessId();
        $svc = new NotificationService();
        $svc->syncAlerts($bizId);

        $this->view('system/notifications', [
            'title' => 'Alerts & Notifications',
            'currentPath' => '/notifications',
            'notifications' => $svc->listRecent($bizId, 60),
        ]);
    }

    public function markNotificationRead(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        (new NotificationService())->markRead(Auth::businessId(), $id);
        $this->redirect('/notifications');
    }

    public function backups(Request $request): never
    {
        $svc = new BackupService();
        $this->view('system/backups', [
            'title' => 'Database Backups & Recovery',
            'currentPath' => '/backups',
            'backups' => $svc->listBackups(Auth::businessId()),
        ]);
    }

    public function createBackup(Request $request): never
    {
        $res = (new BackupService())->createBackup(Auth::businessId(), 'manual');
        Session::flash('success', "Backup '{$res['backup_name']}' created (SHA-256 verified).");
        $this->redirect('/backups');
    }

    public function downloadBackup(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $verified = (new BackupService())->verifyAndGetPath(Auth::businessId(), $id);
        $path = $verified['full_path'];
        $name = $verified['record']['backup_name'];

        http_response_code(200);
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($name) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function restoreBackup(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        (new BackupService())->restoreBackup(Auth::businessId(), $id);
        Session::flash('warning', 'Database restored from verified backup snapshot.');
        $this->redirect('/backups');
    }

    public function syncConflicts(Request $request): never
    {
        $summary = (new SyncService())->getStatusSummary(Auth::businessId());
        $this->view('system/sync_conflicts', [
            'title' => 'Mobile Sync & Conflicts',
            'currentPath' => '/sync-conflicts',
            'summary' => $summary,
        ]);
    }

    public function resolveSyncConflict(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $action = (string) $request->input('action', 'keep_server');
        (new SyncService())->resolveConflict(Auth::businessId(), $id, $action);
        Session::flash('success', 'Sync conflict status updated.');
        $this->redirect('/sync-conflicts');
    }
}
