<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Alerts &amp; Notifications</h2>
        <p class="text-muted small mb-0">Live low-stock alerts, overdue receivables, supplier dues, and daily summary.</p>
    </div>
</div>

<div class="erp-card">
    <div class="list-group list-group-flush">
        <?php if (empty($notifications)): ?>
            <div class="p-4 text-center text-muted">No alerts right now.</div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center <?= (int) $n['is_read'] === 0 ? 'bg-light' : '' ?>">
                    <div>
                        <span class="badge text-bg-secondary text-uppercase me-2"><?= View::e($n['notification_type']) ?></span>
                        <strong><?= View::e($n['title']) ?></strong>
                        <div class="small text-muted mt-1"><?= View::e($n['message']) ?></div>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if (!empty($n['link_url'])): ?>
                            <a href="<?= View::url($n['link_url']) ?>" class="btn btn-sm btn-outline-primary">Open</a>
                        <?php endif; ?>
                        <?php if ((int) $n['is_read'] === 0): ?>
                            <form method="POST" action="<?= View::url('/notifications/' . (int) $n['id'] . '/read') ?>">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm btn-light border">Mark Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
