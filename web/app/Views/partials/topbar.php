<?php
use App\Core\Csrf;
use App\Core\View;
?>
<header class="erp-topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <button class="btn btn-outline-secondary btn-sm d-none d-lg-inline-flex" type="button" id="sidebarToggleBtn" aria-label="Toggle sidebar">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
        <div>
            <h1 class="h5 mb-0 fw-semibold"><?= View::e($title ?? 'Dashboard') ?></h1>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <span class="badge text-bg-light border d-none sm-inline d-md-inline">
            <i class="bi bi-calendar3 me-1"></i> <?= date('d-m-Y') ?> (IST)
        </span>
        <?php if (!empty($authUser)): ?>
            <div class="dropdown">
                <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle text-primary"></i>
                    <span class="d-none d-sm-inline fw-medium"><?= View::e($authUser['full_name']) ?></span>
                    <span class="badge text-bg-primary"><?= View::e($authUser['role_name'] ?? 'User') ?></span>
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
