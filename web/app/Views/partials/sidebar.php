<?php
use App\Core\View;
?>
<aside class="erp-sidebar">
    <div class="erp-brand">
        <div class="erp-brand-icon">
            <i class="bi bi-droplet-half"></i>
        </div>
        <div class="brand-text">
            <div class="fw-bold text-white lh-sm">Plumbing ERP</div>
            <div class="small text-secondary" style="font-size: 0.72rem;">Dealer &amp; Accounting</div>
        </div>
    </div>
    <nav class="erp-nav">
        <?= View::partial('partials/sidebar_links', ['currentPath' => $currentPath ?? '']) ?>
    </nav>
</aside>
