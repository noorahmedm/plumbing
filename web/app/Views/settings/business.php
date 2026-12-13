<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$biz = $context['business'] ?? [];
$settings = $context['settings'] ?? [];
$currentFy = $context['current_fy'] ?? null;
$sequences = $context['invoice_sequences'] ?? [];
$canManage = Auth::can('settings.manage');
?>
<form method="POST" action="<?= View::url('/settings/business') ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
    <?= Csrf::field() ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="erp-card mb-4">
                <div class="erp-card-header">
                    <span><i class="bi bi-building me-2 text-primary"></i>Business Identity &amp; GST Registration</span>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Business / Trade Name *</label>
                            <input type="text" name="name" class="form-control" value="<?= View::e($biz['name'] ?? '') ?>" required <?= $canManage ? '' : 'readonly' ?>>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Legal Entity Name</label>
                            <input type="text" name="legal_name" class="form-control" value="<?= View::e($biz['legal_name'] ?? '') ?>" <?= $canManage ? '' : 'readonly' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">GSTIN (15-char)</label>
                            <input type="text" name="gstin" class="form-control text-uppercase" maxlength="15" value="<?= View::e($biz['gstin'] ?? '') ?>" <?= $canManage ? '' : 'readonly' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">PAN (10-char)</label>
                            <input type="text" name="pan" class="form-control text-uppercase" maxlength="10" value="<?= View::e($biz['pan'] ?? '') ?>" <?= $canManage ? '' : 'readonly' ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">State &amp; GST Code *</label>
                            <select name="state_code" class="form-select" <?= $canManage ? '' : 'disabled' ?>>
                                <?php foreach ($states as $code => $stateName): ?>
                                    <option value="<?= View::e($code) ?>" <?= ($biz['state_code'] ?? '') === (string) $code ? 'selected' : '' ?>>
                                        <?= View::e($code . ' - ' . $stateName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-medium">Primary Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= View::e($biz['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Alternate Phone</label>
                            <input type="text" name="alternate_phone" class="form-control" value="<?= View::e($biz['alternate_phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= View::e($biz['email'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-medium">Address Line 1</label>
                            <input type="text" name="address_line1" class="form-control" value="<?= View::e($biz['address_line1'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Address Line 2</label>
                            <input type="text" name="address_line2" class="form-control" value="<?= View::e($biz['address_line2'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">City</label>
                            <input type="text" name="city" class="form-control" value="<?= View::e($biz['city'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Pincode</label>
                            <input type="text" name="pincode" maxlength="6" class="form-control" value="<?= View::e($biz['pincode'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Website</label>
                            <input type="text" name="website" class="form-control" value="<?= View::e($biz['website'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="erp-card mb-4">
                <div class="erp-card-header">
                    <span><i class="bi bi-bank me-2 text-primary"></i>Bank Details &amp; Invoice Footer</span>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control" value="<?= View::e($biz['bank_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Branch</label>
                            <input type="text" name="bank_branch" class="form-control" value="<?= View::e($biz['bank_branch'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="bank_account_number" class="form-control" value="<?= View::e($biz['bank_account_number'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">IFSC Code</label>
                            <input type="text" name="bank_ifsc" maxlength="11" class="form-control text-uppercase" value="<?= View::e($biz['bank_ifsc'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">UPI ID</label>
                            <input type="text" name="upi_id" class="form-control" value="<?= View::e($biz['upi_id'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Invoice Terms / Footer Note</label>
                            <textarea name="invoice_footer" class="form-control" rows="2"><?= View::e($biz['invoice_footer'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="erp-card">
                <div class="erp-card-header">
                    <span><i class="bi bi-hash me-2 text-primary"></i>Document Numbering (FY <?= View::e($currentFy['label'] ?? '-') ?>)</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Document Type</th>
                                <th>Prefix</th>
                                <th style="width:140px;">Next Number</th>
                                <th>Preview</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($sequences as $seq): ?>
                            <tr>
                                <td class="fw-medium text-uppercase small"><?= View::e(str_replace('_', ' ', $seq['document_type'])) ?></td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="seq_prefix[<?= (int) $seq['id'] ?>]"
                                           value="<?= View::e($seq['prefix']) ?>">
                                </td>
                                <td>
                                    <input type="number" min="1" class="form-control form-control-sm"
                                           name="seq_next[<?= (int) $seq['id'] ?>]"
                                           value="<?= (int) $seq['next_number'] ?>">
                                </td>
                                <td class="small text-muted font-monospace">
                                    <?= View::e($seq['prefix'] . str_pad((string) $seq['next_number'], (int) $seq['padding'], '0', STR_PAD_LEFT)) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="erp-card mb-4">
                <div class="erp-card-header">
                    <span><i class="bi bi-image me-2 text-primary"></i>Business Logo</span>
                </div>
                <div class="p-4 text-center">
                    <?php if (!empty($biz['logo_path'])): ?>
                        <img src="<?= View::url('/' . ltrim($biz['logo_path'], '/')) ?>" alt="Business Logo" class="img-fluid rounded border mb-3" style="max-height:110px;">
                    <?php else: ?>
                        <div class="border rounded py-4 mb-3 text-muted small">No logo uploaded</div>
                    <?php endif; ?>
                    <input type="file" name="logo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">PNG, JPG, or WEBP up to 2 MB.</div>
                </div>
            </div>

            <div class="erp-card mb-4">
                <div class="erp-card-header">
                    <span><i class="bi bi-sliders me-2 text-primary"></i>Tax &amp; ERP Configuration</span>
                </div>
                <div class="p-4">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Default Tax Mode</label>
                        <select name="tax_mode" class="form-select">
                            <option value="exclusive" <?= ($settings['tax_mode'] ?? 'exclusive') === 'exclusive' ? 'selected' : '' ?>>Tax Exclusive (Base + GST)</option>
                            <option value="inclusive" <?= ($settings['tax_mode'] ?? '') === 'inclusive' ? 'selected' : '' ?>>Tax Inclusive (MRP / GST Included)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Default Invoice Template</label>
                        <select name="default_invoice_template" class="form-select">
                            <option value="a4_standard" <?= ($settings['default_invoice_template'] ?? '') === 'a4_standard' ? 'selected' : '' ?>>A4 Standard GST</option>
                            <option value="a4_detailed" <?= ($settings['default_invoice_template'] ?? '') === 'a4_detailed' ? 'selected' : '' ?>>A4 Detailed</option>
                            <option value="a5_compact" <?= ($settings['default_invoice_template'] ?? '') === 'a5_compact' ? 'selected' : '' ?>>A5 Compact</option>
                            <option value="thermal_80mm" <?= ($settings['default_invoice_template'] ?? '') === 'thermal_80mm' ? 'selected' : '' ?>>Thermal POS Receipt</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Thermal Printer Width</label>
                        <select name="thermal_paper_width" class="form-select">
                            <option value="80mm" <?= ($settings['thermal_paper_width'] ?? '80mm') === '80mm' ? 'selected' : '' ?>>80mm Thermal</option>
                            <option value="58mm" <?= ($settings['thermal_paper_width'] ?? '') === '58mm' ? 'selected' : '' ?>>58mm Thermal</option>
                        </select>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="gst_enabled" value="1" id="swGst" <?= ($settings['gst_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="swGst">Enable Indian GST Calculation</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="allow_non_gst_billing" value="1" id="swNonGst" <?= ($settings['allow_non_gst_billing'] ?? '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="swNonGst">Allow Non-GST Estimates</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="allow_negative_stock" value="1" id="swNegStock" <?= ($settings['allow_negative_stock'] ?? '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="swNegStock">Allow Negative Stock (Not Recommended)</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="low_stock_alert_enabled" value="1" id="swLowStock" <?= ($settings['low_stock_alert_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="swLowStock">Low-Stock Alerts</label>
                    </div>
                </div>
            </div>

            <?php if ($canManage): ?>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Save Business Settings
                </button>
            <?php endif; ?>
        </div>
    </div>
</form>
