<?php
use App\Core\View;
?>
<aside class="erp-sidebar">
    <div class="erp-brand">
        <div class="erp-brand-icon">
            <i class="bi bi-droplet-half"></i>
        </div>
        <div class="brand-text">
            <div class="fw-bold text-white lh-sm">PlumbingPro</div>
            <div class="font-monospace" style="font-size: 0.72rem; color: #EBF1FF; opacity: 0.85;">Dealer ERP &bull; INR ₹</div>
        </div>
    </div>
    <nav class="erp-nav">
        <?= View::partial('partials/sidebar_links', ['currentPath' => $currentPath ?? '']) ?>
    </nav>
    <div class="sidebar-footer-box">
        <div class="sidebar-footer-card">
            <div class="text-uppercase fw-semibold" style="font-size: 0.65rem; color: #EBF1FF; opacity: 0.75;">Tax &amp; Accounting</div>
            <div class="font-monospace text-white small mt-1">Double-Entry &bull; GST</div>
        </div>
    </div>
</aside>
