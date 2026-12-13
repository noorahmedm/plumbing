<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$current = $currentPath ?? '';
$isHome = $current === '/dashboard' || $current === '/';
$isSales = str_starts_with($current, '/pos') || str_starts_with($current, '/sales');
$isStock = str_starts_with($current, '/inventory') || str_starts_with($current, '/products');
$isParties = str_starts_with($current, '/khata') || str_starts_with($current, '/customers') || str_starts_with($current, '/suppliers');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#17365D">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="csrf-token" content="<?= View::e(Csrf::token()) ?>">
    <title><?= View::e($title ?? 'PlumbingPro ERP') ?> | PlumbingPro ERP</title>
    <link rel="manifest" href="<?= View::url('/manifest.webmanifest') ?>">
    <link rel="apple-touch-icon" href="<?= View::asset('icons/apple-touch-icon.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= View::asset('icons/icon-192.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= View::asset('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="erp-shell">
    <?= View::partial('partials/sidebar', ['currentPath' => $current]) ?>

    <div class="erp-main">
        <?= View::partial('partials/topbar', ['title' => $title ?? 'Dashboard', 'authUser' => $authUser ?? null]) ?>
        <?= View::partial('partials/module_tabs', ['currentPath' => $current]) ?>

        <main class="erp-content">
            <?= View::partial('partials/alerts', ['flashes' => $flashes ?? []]) ?>
            <?= $content ?? '' ?>
        </main>
    </div>
</div>

<!-- Mobile Stitch 5-Tab Bottom App Bar (< 992px) -->
<nav class="pwa-bottom-nav d-lg-none" aria-label="Mobile Navigation">
    <a href="<?= View::url('/dashboard') ?>" class="pwa-nav-item <?= $isHome ? 'active' : '' ?>">
        <i class="bi bi-house-door<?= $isHome ? '-fill' : '' ?>"></i>
        <span>Home</span>
    </a>
    <?php if (Auth::can('sales.create')): ?>
        <a href="<?= View::url('/pos') ?>" class="pwa-nav-item <?= $isSales ? 'active' : '' ?>">
            <i class="bi bi-upc-scan"></i>
            <span>Sales</span>
        </a>
    <?php else: ?>
        <a href="<?= View::url('/sales') ?>" class="pwa-nav-item <?= $isSales ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i>
            <span>Sales</span>
        </a>
    <?php endif; ?>
    <a href="<?= View::url('/inventory') ?>" class="pwa-nav-item <?= $isStock ? 'active' : '' ?>">
        <i class="bi bi-boxes"></i>
        <span>Stock</span>
    </a>
    <a href="<?= View::url('/khata') ?>" class="pwa-nav-item <?= $isParties ? 'active' : '' ?>">
        <i class="bi bi-people<?= $isParties ? '-fill' : '' ?>"></i>
        <span>Parties</span>
    </a>
    <button type="button" class="pwa-nav-item" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-label="More modules">
        <i class="bi bi-grid-fill"></i>
        <span>More</span>
    </button>
</nav>

<!-- Mobile Navigation Offcanvas Drawer -->
<div class="offcanvas offcanvas-start erp-mobile-drawer text-white" tabindex="-1" id="mobileNavDrawer">
    <div class="offcanvas-header border-bottom border-white border-opacity-15">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-brand-icon" style="width:28px;height:28px;font-size:0.85rem;"><i class="bi bi-droplet-half"></i></span>
            <h5 class="offcanvas-title mb-0 fs-6 fw-bold">PlumbingPro Modules</h5>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-2">
        <button type="button" class="btn btn-primary btn-sm w-100 mb-2 js-pwa-install-btn d-none">
            <i class="bi bi-download me-1"></i> Install Mobile App
        </button>
        <?= View::partial('partials/sidebar_links', ['currentPath' => $current]) ?>
    </div>
</div>

<script>window.__ERP_BASE__ = <?= json_encode(rtrim(View::url('/'), '/'), JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= View::asset('js/app.js') ?>"></script>
<script src="<?= View::asset('js/dashboard.js') ?>"></script>
<script src="<?= View::asset('js/pwa.js') ?>"></script>
</body>
</html>
