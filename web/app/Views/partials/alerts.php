<?php
use App\Core\View;

if (!empty($flashes)):
    foreach ($flashes as $type => $messages):
        foreach ($messages as $msg):
            $bsType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info';
?>
    <div class="alert alert-<?= $bsType ?> alert-dismissible fade show shadow-sm" role="alert" data-auto-dismiss="true">
        <?= View::e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
        endforeach;
    endforeach;
endif;
