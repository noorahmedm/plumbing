<?php
use App\Core\View;
?>
<div class="text-center py-4">
    <div class="display-5 fw-bold text-danger mb-2"><?= (int) ($statusCode ?? 500) ?></div>
    <h1 class="h4 mb-2"><?= View::e($title ?? 'Error') ?></h1>
    <p class="text-muted mb-4"><?= View::e($message ?? 'Something went wrong.') ?></p>
    <a href="<?= View::url('/dashboard') ?>" class="btn btn-primary">Return to Dashboard</a>
    <?php if (!empty($debug) && !empty($trace)): ?>
        <pre class="text-start bg-light p-3 rounded mt-4 small overflow-auto" style="max-height:240px;"><?= View::e($trace) ?></pre>
    <?php endif; ?>
</div>
