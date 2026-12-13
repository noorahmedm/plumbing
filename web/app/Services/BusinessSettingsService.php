<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Business;
use App\Models\FinancialYear;

final class BusinessSettingsService
{
    private Business $businesses;
    private FinancialYear $financialYears;

    public function __construct()
    {
        $this->businesses = new Business();
        $this->financialYears = new FinancialYear();
    }

    public function getContext(int $businessId): array
    {
        $business = $this->businesses->find($businessId);
        $settings = $this->businesses->getSettings($businessId);
        $currentFy = $this->financialYears->getCurrent($businessId);
        $financialYears = $this->financialYears->listByBusiness($businessId);
        $sequences = $currentFy ? $this->businesses->getInvoiceSequences($businessId, (int) $currentFy['id']) : [];

        return [
            'business' => $business,
            'settings' => $settings,
            'current_fy' => $currentFy,
            'financial_years' => $financialYears,
            'invoice_sequences' => $sequences,
        ];
    }

    public function updateBusiness(int $businessId, array $profileData, array $settingsData, ?array $logoFile = null): void
    {
        $old = $this->businesses->find($businessId);

        Database::transaction(function () use ($businessId, $profileData, $settingsData, $logoFile, $old): void {
            $this->businesses->updateProfile($businessId, $profileData);
            $this->businesses->upsertSettings($businessId, [
                'tax_mode' => $settingsData['tax_mode'] ?? 'exclusive',
                'gst_enabled' => !empty($settingsData['gst_enabled']) ? '1' : '0',
                'allow_non_gst_billing' => !empty($settingsData['allow_non_gst_billing']) ? '1' : '0',
                'allow_negative_stock' => !empty($settingsData['allow_negative_stock']) ? '1' : '0',
                'default_invoice_template' => $settingsData['default_invoice_template'] ?? 'a4_standard',
                'thermal_paper_width' => $settingsData['thermal_paper_width'] ?? '80mm',
                'low_stock_alert_enabled' => !empty($settingsData['low_stock_alert_enabled']) ? '1' : '0',
            ], 'configuration');

            if ($logoFile !== null) {
                $logoPath = $this->storeLogo($logoFile);
                $this->businesses->updateLogoPath($businessId, $logoPath);
            }

            AuditService::log(
                'settings',
                'business_updated',
                'Updated business profile and ERP settings',
                'business',
                $businessId,
                ['name' => $old['name'] ?? '', 'gstin' => $old['gstin'] ?? ''],
                ['name' => $profileData['name'], 'gstin' => $profileData['gstin'] ?? '']
            );
        });
    }

    private function storeLogo(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new ValidationException(['logo' => 'Logo upload failed.']);
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new ValidationException(['logo' => 'Logo image must be 2 MB or smaller.']);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            throw new ValidationException(['logo' => 'Logo must be a valid PNG, JPG, or WEBP image.']);
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = 'logo_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $dest = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new ValidationException(['logo' => 'Unable to save uploaded logo file.']);
        }

        return 'assets/uploads/' . $filename;
    }
}
