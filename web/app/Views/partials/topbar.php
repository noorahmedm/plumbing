<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$fullName = (string) ($authUser['full_name'] ?? 'User');
$parts = preg_split('/\s+/', trim($fullName)) ?: ['U'];
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<header class="erp-topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <button class="btn btn-outline-secondary btn-sm d-none d-lg-inline-flex" type="button" id="sidebarToggleBtn" aria-label="Toggle sidebar">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small d-none d-md-inline">PlumbingPro</span>
            <i class="bi bi-chevron-right text-muted small d-none d-md-inline"></i>
            <h1 class="h6 mb-0 fw-semibold"><?= View::e($title ?? 'Dashboard') ?></h1>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
        <span class="badge text-bg-light border font-monospace d-none d-md-inline py-2 px-2">
            <i class="bi bi-calendar3 me-1 text-primary"></i><?= date('d-m-Y') ?> IST
        </span>
        <?php if (Auth::can('sales.create')): ?>
            <a href="<?= View::url('/pos') ?>" class="btn btn-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                <i class="bi bi-lightning-charge-fill"></i> Fast POS
            </a>
        <?php endif; ?>
        <?php if (Auth::can('reports.view')): ?>
            <a href="<?= View::url('/notifications') ?>" class="btn btn-outline-secondary btn-sm d-none d-md-inline-flex" title="Notifications">
                <i class="bi bi-bell"></i>
            </a>
        <?php endif; ?>
        <?php if (!empty($authUser)): ?>
            <div class="dropdown ps-md-2 border-md-start">
                <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
                    <span class="user-avatar-chip"><?= View::e($initials) ?></span>
                    <span class="d-none d-sm-inline fw-medium small"><?= View::e($fullName) ?></span>
                    <span class="badge rounded-pill text-bg-primary d-none d-md-inline"><?= View::e($authUser['role_name'] ?? 'User') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="dropdown-header small">
                        Signed in as <strong><?= View::e($authUser['username']) ?></strong>
                    </li>
                    <li><a class="dropdown-item" href="<?= View::url('/profile/password') ?>"><i class="bi bi-key me-2"></i>Change Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?= View::url('/logout') ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</header>
