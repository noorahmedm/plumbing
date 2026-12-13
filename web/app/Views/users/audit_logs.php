<?php
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Immutable Audit Logs</h2>
        <p class="text-muted small mb-0">Security and operational event trail (last 100 entries).</p>
    </div>
    <form method="GET" action="<?= View::url('/audit-logs') ?>" class="d-flex gap-2">
        <select name="module" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Modules</option>
            <?php foreach (['auth', 'settings', 'users'] as $mod): ?>
                <option value="<?= $mod ?>" <?= ($selectedModule ?? '') === $mod ? 'selected' : '' ?>>
                    <?= ucfirst($mod) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Timestamp (IST)</th>
                    <th>User</th>
                    <th>Module</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No matching audit log records found.</td></tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="small text-muted">#<?= (int) $log['id'] ?></td>
                        <td class="small text-nowrap"><?= View::formatDate($log['created_at'], true) ?></td>
                        <td class="small fw-medium"><?= View::e($log['user_name'] ?? 'System') ?></td>
                        <td><span class="badge text-bg-light border"><?= View::e($log['module']) ?></span></td>
                        <td class="small font-monospace"><?= View::e($log['action']) ?></td>
                        <td class="small"><?= View::e($log['description']) ?></td>
                        <td class="small text-muted"><?= View::e($log['ip_address'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
