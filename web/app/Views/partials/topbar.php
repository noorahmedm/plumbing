<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$fullName = (string) ($authUser['full_name'] ?? 'User');
$parts = preg_split('/\s+/', trim($fullName)) ?: ['U'];
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<header class="erp-topbar">
    <div class="d-flex align-items-center gap-2 gap-md-3">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <button class="btn btn-outline-secondary btn-sm d-none d-lg-inline-flex" type="button" id="sidebarToggleBtn" aria-label="Toggle sidebar">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
        <nav aria-label="Breadcrumb" class="d-flex align-items-center gap-2">
            <span class="text-muted small fw-medium d-none d-md-inline">PlumbingPro</span>
            <i class="bi bi-chevron-right text-muted small d-none d-md-inline" style="font-size:0.7rem;"></i>
            <h1 class="h6 mb-0 fw-semibold text-truncate" style="max-width:260px;"><?= View::e($title ?? 'Dashboard') ?></h1>
        </nav>
    </div>

    <div class="d-flex align-items-center gap-2">
        <?php if (Auth::can('products.view')): ?>
            <form method="GET" action="<?= View::url('/products') ?>" class="d-none d-xl-flex align-items-center position-relative" style="width:270px;">
                <i class="bi bi-search text-muted position-absolute ms-2 ps-1 small" style="pointer-events:none;"></i>
                <input type="search" id="globalQuickSearch" name="q" class="form-control form-control-sm ps-4 pe-5 bg-light" placeholder="Search SKU, product, HSN (Ctrl+K)" aria-label="Global search">
                <span class="position-absolute end-0 me-2 badge text-bg-light border text-muted font-monospace" style="font-size:0.65rem;pointer-events:none;">Ctrl+K</span>
            </form>
        <?php endif; ?>

        <span id="pwaNetStatusPill" class="stitch-pill stitch-pill-success d-none d-sm-inline-flex">Online</span>

        <button type="button" id="pwaInstallBtn" class="btn btn-outline-primary btn-sm js-pwa-install-btn d-none">
            <i class="bi bi-download me-1"></i>Install
        </button>

        <!-- Zoho-Style + Quick Create Menu -->
        <div class="dropdown d-none d-sm-block">
            <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-plus-circle-fill me-1"></i>New
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:210px;">
                <li class="dropdown-header small text-uppercase">Quick Transactions</li>
                <?php if (Auth::can('sales.create')): ?>
                    <li><a class="dropdown-item small" href="<?= View::url('/pos') ?>"><i class="bi bi-upc-scan me-2 text-primary"></i>POS Retail / Wholesale Bill</a></li>
                    <li><a class="dropdown-item small" href="<?= View::url('/sales/quotations') ?>"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Quotation / Estimate</a></li>
                    <li><a class="dropdown-item small" href="<?= View::url('/khata') ?>"><i class="bi bi-cash-coin me-2 text-success"></i>Collect Customer Payment</a></li>
                <?php endif; ?>
                <?php if (Auth::can('purchases.manage')): ?>
                    <li><a class="dropdown-item small" href="<?= View::url('/purchases/create') ?>"><i class="bi bi-receipt-cutoff me-2 text-warning"></i>Record Purchase Bill</a></li>
                <?php endif; ?>
                <?php if (Auth::can('products.manage')): ?>
                    <li><a class="dropdown-item small" href="<?= View::url('/products') ?>"><i class="bi bi-box-seam me-2 text-info"></i>Product Catalog</a></li>
                <?php endif; ?>
                <?php if (Auth::can('accounting.manage')): ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item small" href="<?= View::url('/expenses') ?>"><i class="bi bi-wallet2 me-2 text-danger"></i>Record Expense</a></li>
                    <li><a class="dropdown-item small" href="<?= View::url('/accounting/vouchers') ?>"><i class="bi bi-journal-plus me-2 text-secondary"></i>Journal / Contra Voucher</a></li>
                <?php endif; ?>
            </ul>
        </div>

        <?php if (Auth::can('sales.create')): ?>
            <a href="<?= View::url('/pos') ?>" class="btn btn-primary btn-sm d-none d-md-inline-flex align-items-center gap-1 fw-semibold">
                <i class="bi bi-lightning-charge-fill"></i> POS <span class="badge bg-white bg-opacity-25 font-monospace ms-1" style="font-size:0.65rem;">F9</span>
            </a>
        <?php endif; ?>

        <?php if (Auth::can('reports.view')): ?>
            <a href="<?= View::url('/notifications') ?>" class="btn btn-outline-secondary btn-sm d-none d-md-inline-flex" title="Alerts & Notifications">
                <i class="bi bi-bell"></i>
            </a>
        <?php endif; ?>

        <?php if (!empty($authUser)): ?>
            <div class="dropdown ps-md-1">
                <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
                    <span class="user-avatar-chip"><?= View::e($initials) ?></span>
                    <span class="d-none d-xl-inline fw-medium small"><?= View::e($fullName) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="dropdown-header small">
                        <strong><?= View::e($fullName) ?></strong><br>
                        <span class="text-muted"><?= View::e($authUser['role_name'] ?? 'User') ?> &bull; <?= date('d-m-Y') ?></span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item small" href="<?= View::url('/profile/password') ?>"><i class="bi bi-key me-2"></i>Change Password</a></li>
                    <?php if (Auth::can('settings.view')): ?>
                        <li><a class="dropdown-item small" href="<?= View::url('/settings/business') ?>"><i class="bi bi-building-gear me-2"></i>Business Settings</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?= View::url('/logout') ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="dropdown-item small text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</header>
