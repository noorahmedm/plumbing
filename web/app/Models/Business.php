<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Business extends Model
{
    protected string $table = 'businesses';

    public function getActive(): ?array
    {
        $stmt = $this->db()->query("SELECT * FROM businesses WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getSettings(int $businessId): array
    {
        $stmt = $this->db()->prepare("SELECT setting_key, setting_value FROM business_settings WHERE business_id = :business_id");
        $stmt->execute(['business_id' => $businessId]);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public function updateProfile(int $businessId, array $data): void
    {
        $stmt = $this->db()->prepare("
            UPDATE businesses
            SET name = :name,
                legal_name = :legal_name,
                gstin = :gstin,
                pan = :pan,
                state_name = :state_name,
                state_code = :state_code,
                phone = :phone,
                alternate_phone = :alternate_phone,
                email = :email,
                website = :website,
                address_line1 = :address_line1,
                address_line2 = :address_line2,
                city = :city,
                pincode = :pincode,
                bank_name = :bank_name,
                bank_branch = :bank_branch,
                bank_account_number = :bank_account_number,
                bank_ifsc = :bank_ifsc,
                upi_id = :upi_id,
                invoice_footer = :invoice_footer
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $businessId,
            'name' => $data['name'],
            'legal_name' => $data['legal_name'] ?? null,
            'gstin' => $data['gstin'] ? strtoupper($data['gstin']) : null,
            'pan' => $data['pan'] ? strtoupper($data['pan']) : null,
            'state_name' => $data['state_name'],
            'state_code' => $data['state_code'],
            'phone' => $data['phone'] ?? null,
            'alternate_phone' => $data['alternate_phone'] ?? null,
            'email' => $data['email'] ?? null,
            'website' => $data['website'] ?? null,
            'address_line1' => $data['address_line1'] ?? null,
            'address_line2' => $data['address_line2'] ?? null,
            'city' => $data['city'] ?? null,
            'pincode' => $data['pincode'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'bank_branch' => $data['bank_branch'] ?? null,
            'bank_account_number' => $data['bank_account_number'] ?? null,
            'bank_ifsc' => $data['bank_ifsc'] ? strtoupper($data['bank_ifsc']) : null,
            'upi_id' => $data['upi_id'] ?? null,
            'invoice_footer' => $data['invoice_footer'] ?? null,
        ]);
    }

    public function updateLogoPath(int $businessId, string $logoPath): void
    {
        $stmt = $this->db()->prepare("UPDATE businesses SET logo_path = :logo_path WHERE id = :id");
        $stmt->execute(['id' => $businessId, 'logo_path' => $logoPath]);
    }

    public function upsertSettings(int $businessId, array $settings, string $group = 'general'): void
    {
        $stmt = $this->db()->prepare("
            INSERT INTO business_settings (business_id, setting_key, setting_value, setting_group)
            VALUES (:business_id, :setting_key, :setting_value, :setting_group)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($settings as $key => $val) {
            $stmt->execute([
                'business_id' => $businessId,
                'setting_key' => $key,
                'setting_value' => (string) $val,
                'setting_group' => $group,
            ]);
        }
    }

    public function getInvoiceSequences(int $businessId, int $financialYearId): array
    {
        $stmt = $this->db()->prepare("
            SELECT * FROM invoice_sequences
            WHERE business_id = :business_id AND financial_year_id = :fy_id
            ORDER BY id ASC
        ");
        $stmt->execute(['business_id' => $businessId, 'fy_id' => $financialYearId]);
        return $stmt->fetchAll();
    }

    public function updateInvoiceSequencePrefix(int $id, string $prefix, int $nextNumber): void
    {
        $stmt = $this->db()->prepare("
            UPDATE invoice_sequences SET prefix = :prefix, next_number = :next_number WHERE id = :id
        ");
        $stmt->execute(['id' => $id, 'prefix' => $prefix, 'next_number' => $nextNumber]);
    }
}
