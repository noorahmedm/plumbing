<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Database Backups &amp; Recovery</h2>
        <p class="text-muted small mb-0">Stored inside protected non-public storage with SHA-256 integrity verification.</p>
    </div>
    <form method="POST" action="<?= View::url('/backups/create') ?>">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-cloud-arrow-down me-1"></i> Create Manual Backup Now</button>
    </form>
</div>

<div class="erp-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>File Name</th><th>Date (IST)</th><th>Type</th><th class="text-end">Size</th><th>SHA-256</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($backups)): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">No backups created yet.</td></tr>
            <?php else: ?>
                <?php foreach ($backups as $b): ?>
                    <tr>
                        <td class="font-monospace small fw-semibold"><?= View::e($b['backup_name']) ?></td>
                        <td class="small tabular-nums"><?= View::formatDate($b['created_at'], true) ?></td>
                        <td class="small text-uppercase"><?= View::e($b['backup_type']) ?></td>
                        <td class="small text-end tabular-nums"><?= number_format((float) $b['file_size_bytes'] / 1024, 1) ?> KB</td>
                        <td class="font-monospace small text-muted"><?= View::e(substr($b['sha256_checksum'], 0, 14)) ?>...</td>
                        <td><span class="stitch-pill stitch-pill-success text-uppercase"><?= View::e($b['status']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= View::url('/backups/' . (int) $b['id'] . '/download') ?>" class="btn btn-sm btn-outline-primary">Download</a>
                            <button type="button" class="btn btn-sm btn-outline-danger js-open-restore-modal"
                                    data-id="<?= (int) $b['id'] ?>"
                                    data-name="<?= View::e($b['backup_name']) ?>">
                                Restore
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Confirm Backup Restore Modal -->
<div class="modal fade" id="confirmRestoreModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="" id="restoreBackupForm" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Database Restore</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small mb-2">Are you sure you want to restore the entire database from snapshot:</p>
                <div class="p-2 rounded bg-light border font-monospace small fw-semibold" id="restoreBackupName"></div>
                <p class="small text-danger mt-2 mb-0">Any changes posted after this snapshot was created will be overwritten.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger btn-sm">Confirm &amp; Restore</button>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('.js-open-restore-modal').forEach(btn => {
    btn.addEventListener('click', () => {
        const base = <?= json_encode(rtrim(View::url('/'), '/')) ?>;
        document.getElementById('restoreBackupForm').action = base + '/backups/' + btn.dataset.id + '/restore';
        document.getElementById('restoreBackupName').textContent = btn.dataset.name;
        new bootstrap.Modal(document.getElementById('confirmRestoreModal')).show();
    });
});
</script>
