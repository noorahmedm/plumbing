<?php
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
?>
<div class="text-center mb-4">
    <div class="erp-brand-icon mx-auto mb-3" style="width:52px;height:52px;font-size:1.4rem;">
        <i class="bi bi-droplet-half"></i>
    </div>
    <h1 class="h4 fw-bold mb-1"><?= View::e($business['name'] ?? 'Plumbing ERP') ?></h1>
    <p class="text-muted small mb-0">Dealer Management &amp; Double-Entry Accounting</p>
</div>

<form method="POST" action="<?= View::url('/login') ?>" class="needs-validation" novalidate>
    <?= Csrf::field() ?>

    <div class="mb-3">
        <label for="identifier" class="form-label fw-medium">Username or Email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="identifier" name="identifier"
                   value="<?= View::e(Session::old('identifier')) ?>"
                   placeholder="owner or owner@plumbing.local" required autofocus>
            <div class="invalid-feedback">Please enter your username or email.</div>
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label fw-medium">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Enter password" required>
            <div class="invalid-feedback">Please enter your password.</div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <span class="small text-muted"><i class="bi bi-shield-lock me-1"></i>Protected Session</span>
        <a href="<?= View::url('/forgot-password') ?>" class="small text-decoration-none">Forgot password?</a>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to ERP
    </button>
</form>
