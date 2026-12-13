<?php
use App\Core\View;
?>
<div class="text-center py-4">
    <div class="display-5 fw-bold text-warning mb-2">403</div>
    <h1 class="h4 mb-2">Access Denied</h1>
    <p class="text-muted mb-4"><?= View::e($message ?? 'You do not have permission to access this resource.') ?></p>
    <a href="<?= View::url('/dashboard') ?>" class="btn btn-primary">Return to Dashboard</a>
</div>
