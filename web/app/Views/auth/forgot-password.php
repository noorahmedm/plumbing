<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Password Recovery</h1>
    <p class="text-muted small mb-0">Generate a time-limited recovery token for your account.</p>
</div>

<?php if (!empty($issuedToken)): ?>
    <div class="alert alert-warning small">
        <strong>Local Development Recovery Token:</strong><br>
        <code><?= View::e($issuedToken) ?></code>
    </div>
<?php endif; ?>

<form method="POST" action="<?= View::url('/forgot-password') ?>" class="mb-4 pb-3 border-bottom needs-validation" novalidate>
    <?= Csrf::field() ?>
    <div class="mb-3">
        <label for="identifier" class="form-label fw-medium">Username or Email</label>
        <input type="text" class="form-control" id="identifier" name="identifier" required>
    </div>
    <button type="submit" class="btn btn-outline-primary w-100">Request Reset Token</button>
</form>

<form method="POST" action="<?= View::url('/reset-password') ?>" class="needs-validation" novalidate>
    <?= Csrf::field() ?>
    <h2 class="h6 fw-semibold mb-3">Apply Reset Token</h2>
    <div class="mb-2">
        <label class="form-label small">Recovery Token</label>
        <input type="text" class="form-control form-control-sm" name="token" value="<?= View::e($issuedToken ?? '') ?>" required>
    </div>
    <div class="mb-2">
        <label class="form-label small">New Password (min 8 chars)</label>
        <input type="password" class="form-control form-control-sm" name="new_password" minlength="8" required>
    </div>
    <div class="mb-3">
        <label class="form-label small">Confirm New Password</label>
        <input type="password" class="form-control form-control-sm" name="confirm_password" minlength="8" required>
    </div>
    <button type="submit" class="btn btn-primary w-100">Reset Password</button>
</form>

<div class="text-center mt-3">
    <a href="<?= View::url('/login') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Sign In</a>
</div>
