<?php
use App\Core\View;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'Sign In') ?> | PlumbingPro ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= View::asset('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="auth-split">
    <aside class="auth-brand-panel">
        <div class="d-flex align-items-center gap-3">
            <div class="erp-brand-icon" style="width:40px;height:40px;">
                <i class="bi bi-droplet-half fs-5"></i>
            </div>
            <div>
                <div class="fw-bold fs-5 lh-sm">PlumbingPro</div>
                <div class="small" style="color:#EBF1FF;opacity:0.85;">Dealer ERP &amp; GST Accounting</div>
            </div>
        </div>

        <div class="my-auto py-4" style="max-width:440px;">
            <span class="badge rounded-pill px-3 py-2 mb-3 fw-medium" style="background:rgba(255,255,255,0.12);color:#EBF1FF;">
                <i class="bi bi-patch-check-fill me-1"></i> Built for Indian Plumbing &amp; Sanitaryware Dealers
            </span>
            <h1 class="fw-bold mb-3" style="font-size:2rem;line-height:1.25;">
                Fast POS Billing, Pipe Inventory &amp; GST Compliance.
            </h1>
            <p class="mb-4" style="color:#EBF1FF;opacity:0.9;">
                Manage retail counters, wholesale contractor credit, multi-unit pipe cutting, and GSTR-1/3B filings from one unified workspace.
            </p>
            <div class="row g-3 pt-3 border-top border-white border-opacity-15">
                <div class="col-6">
                    <div class="fs-5 fw-bold tabular-nums">100% GST</div>
                    <div class="small" style="color:#EBF1FF;opacity:0.8;">HSN, CGST/SGST &amp; Credit Notes</div>
                </div>
                <div class="col-6">
                    <div class="fs-5 fw-bold tabular-nums">8+ Units</div>
                    <div class="small" style="color:#EBF1FF;opacity:0.8;">PCS, MTR, FT, KG, BOX &amp; LTR</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center pt-3 border-top border-white border-opacity-15 small" style="color:#EBF1FF;opacity:0.85;">
            <span><?= View::e($business['name'] ?? 'PlumbingPro ERP') ?></span>
            <span class="font-monospace">FY April–March</span>
        </div>
    </aside>

    <main class="auth-form-panel">
        <div class="auth-card-stitch">
            <?= View::partial('partials/alerts', ['flashes' => $flashes ?? []]) ?>
            <?= $content ?? '' ?>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= View::asset('js/app.js') ?>"></script>
</body>
</html>
