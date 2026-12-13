<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="erp-card">
            <div class="erp-card-header">
                <span><i class="bi bi-key me-2 text-primary"></i>Change Account Password</span>
            </div>
            <div class="p-4">
                <form method="POST" action="<?= View::url('/profile/password') ?>" class="needs-validation" novalidate>
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password (minimum 8 characters)</label>
                        <input type="password" name="new_password" class="form-control" minlength="8" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
