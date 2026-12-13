<?php
use App\Core\View;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'Plumbing ERP') ?> | Plumbing ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Code+Pro:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= View::asset('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="erp-shell">
    <?= View::partial('partials/sidebar', ['currentPath' => $currentPath ?? '']) ?>

    <div class="erp-main">
        <?= View::partial('partials/topbar', ['title' => $title ?? 'Dashboard', 'authUser' => $authUser ?? null]) ?>

        <main class="erp-content">
            <?= View::partial('partials/alerts', ['flashes' => $flashes ?? []]) ?>
            <?= $content ?? '' ?>
        </main>
    </div>
</div>

<!-- Mobile Navigation Offcanvas -->
<div class="offcanvas offcanvas-start erp-mobile-drawer text-white" tabindex="-1" id="mobileNavDrawer">
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title">Plumbing ERP</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-2">
        <?= View::partial('partials/sidebar_links', ['currentPath' => $currentPath ?? '']) ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= View::asset('js/app.js') ?>"></script>
<script src="<?= View::asset('js/dashboard.js') ?>"></script>
</body>
</html>
