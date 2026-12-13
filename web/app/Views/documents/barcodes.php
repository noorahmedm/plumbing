<?php
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Printable Barcode Labels</h2>
        <p class="text-muted small mb-0">Print shelf &amp; pipe stickers directly from your browser.</p>
    </div>
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i> Print Labels</button>
</div>

<div class="row g-3">
    <?php foreach ($items as $it): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="erp-card p-3 text-center">
                <div class="small fw-bold text-truncate"><?= View::e($it['product_name']) ?></div>
                <div class="text-muted" style="font-size:0.72rem;"><?= View::e($it['variant_name']) ?></div>
                <div class="my-2 py-1 border-top border-bottom font-monospace fw-bold" style="letter-spacing:2px;font-size:0.9rem;">
                    *<?= View::e($it['barcode']) ?>*
                </div>
                <div class="d-flex justify-content-between small">
                    <span>MRP <?= View::formatInr($it['mrp']) ?></span>
                    <strong class="text-primary"><?= View::formatInr($it['retail_price']) ?>/<?= View::e($it['base_unit_code']) ?></strong>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
