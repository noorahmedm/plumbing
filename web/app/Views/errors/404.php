<?php
use App\Core\View;
?>
<div class="text-center py-4">
    <div class="display-5 fw-bold text-secondary mb-2">404</div>
    <h1 class="h4 mb-2">Page Not Found</h1>
    <p class="text-muted mb-4"><?= View::e($message ?? 'The requested page could not be found.') ?></p>
    <a href="<?= View::url('/dashboard') ?>" class="btn btn-primary">Return to Dashboard</a>
</div>
