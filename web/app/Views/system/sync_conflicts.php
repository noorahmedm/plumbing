<?php
use App\Core\Csrf;
use App\Core\View;

$counts = $summary['counts'] ?? [];
$conflicts = $summary['conflicts'] ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Mobile Sync Status &amp; Conflict Resolution</h2>
        <p class="text-muted small mb-0">Server-authoritative sync logs for the Android Owner App.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Synchronized</div><div class="h4 fw-bold text-success mb-0"><?= (int) ($counts['synchronized'] ?? 0) ?></div></div></div>
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Pending / Syncing</div><div class="h4 fw-bold text-primary mb-0"><?= (int) (($counts['pending'] ?? 0) + ($counts['synchronizing'] ?? 0)) ?></div></div></div>
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Conflicts</div><div class="h4 fw-bold text-danger mb-0"><?= (int) ($counts['conflict'] ?? 0) ?></div></div></div>
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Failed</div><div class="h4 fw-bold text-warning mb-0"><?= (int) ($counts['failed'] ?? 0) ?></div></div></div>
</div>

<div class="erp-card">
    <div class="erp-card-header"><span>Recorded Sync Conflicts</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Device</th><th>Type</th><th>Client UUID</th><th>Conflict Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($conflicts)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No sync conflicts recorded.</td></tr>
            <?php else: ?>
                <?php foreach ($conflicts as $c): ?>
                    <tr>
                        <td class="small"><?= View::formatDate($c['created_at'], true) ?></td>
                        <td class="small"><?= View::e($c['device_name'] ?? 'Android') ?></td>
                        <td class="small text-uppercase"><?= View::e($c['operation_type']) ?></td>
                        <td class="font-monospace small"><?= View::e(substr($c['client_uuid'], 0, 12)) ?>...</td>
                        <td class="small text-danger"><?= View::e($c['conflict_reason']) ?></td>
                        <td><span class="badge text-bg-<?= $c['resolution_status'] === 'unresolved' ? 'danger' : 'success' ?>"><?= View::e($c['resolution_status']) ?></span></td>
                        <td class="text-end">
                            <?php if ($c['resolution_status'] === 'unresolved'): ?>
                                <form method="POST" action="<?= View::url('/sync-conflicts/' . (int) $c['id'] . '/resolve') ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="keep_server">
                                    <button type="submit" class="btn btn-sm btn-outline-primary py-0">Mark Resolved</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
