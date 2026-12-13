<?php
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
?>
<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Sign in to PlumbingPro</h2>
    <p class="text-muted small mb-0">Enter your dealer credentials to access <?= View::e($business['name'] ?? 'your workspace') ?>.</p>
</div>

<form method="POST" action="<?= View::url('/login') ?>" class="needs-validation" novalidate>
    <?= Csrf::field() ?>

    <div class="mb-3">
        <label for="identifier" class="form-label small fw-semibold">Username or Email</label>
        <div class="input-group">
            <span class="input-group-text bg-white text-muted"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="identifier" name="identifier"
                   value="<?= View::e(Session::old('identifier')) ?>"
                   placeholder="owner or owner@plumbing.local" required autofocus>
            <div class="invalid-feedback">Please enter your username or email.</div>
        </div>
    </div>

    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="password" class="form-label small fw-semibold mb-0">Password</label>
            <a href="<?= View::url('/forgot-password') ?>" class="small text-decoration-none fw-medium">Forgot password?</a>
        </div>
        <div class="input-group">
            <span class="input-group-text bg-white text-muted"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Enter password" required>
            <button type="button" class="btn btn-outline-secondary" id="togglePwdBtn" aria-label="Show password">
                <i class="bi bi-eye"></i>
            </button>
            <div class="invalid-feedback">Please enter your password.</div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <span class="small text-muted"><i class="bi bi-shield-lock me-1 text-success"></i>Protected Session</span>
        <span class="small font-monospace text-muted">IST / INR ₹</span>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
        Sign In to Workspace <i class="bi bi-arrow-right ms-1"></i>
    </button>
</form>

<script>
document.getElementById('togglePwdBtn')?.addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const icon = this.querySelector('i');
    if (!pwd) return;
    const show = pwd.type === 'password';
    pwd.type = show ? 'text' : 'password';
    if (icon) {
        icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    }
});
</script>
