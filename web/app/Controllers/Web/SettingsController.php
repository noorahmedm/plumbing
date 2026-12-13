<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Business;
use App\Services\BusinessSettingsService;

final class SettingsController extends Controller
{
    private BusinessSettingsService $service;

    public function __construct()
    {
        $this->service = new BusinessSettingsService();
    }

    public function business(Request $request): never
    {
        $constants = require dirname(__DIR__, 3) . '/config/constants.php';
        $context = $this->service->getContext(Auth::businessId());

        $this->view('settings/business', [
            'title' => 'Business & Tax Settings',
            'currentPath' => '/settings/business',
            'context' => $context,
            'states' => $constants['indian_states'],
        ]);
    }

    public function updateBusiness(Request $request): never
    {
        $constants = require dirname(__DIR__, 3) . '/config/constants.php';
        $states = $constants['indian_states'];

        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:150',
            'legal_name' => 'nullable|max:180',
            'gstin' => 'nullable|gstin',
            'pan' => 'nullable|pan',
            'state_code' => 'required|in:' . implode(',', array_keys($states)),
            'phone' => 'nullable|max:20',
            'alternate_phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:150',
            'website' => 'nullable|max:150',
            'address_line1' => 'nullable|max:255',
            'address_line2' => 'nullable|max:255',
            'city' => 'nullable|max:100',
            'pincode' => 'nullable|pincode',
            'bank_name' => 'nullable|max:120',
            'bank_branch' => 'nullable|max:120',
            'bank_account_number' => 'nullable|max:40',
            'bank_ifsc' => 'nullable|ifsc',
            'upi_id' => 'nullable|max:100',
            'invoice_footer' => 'nullable|max:1000',
            'tax_mode' => 'required|in:exclusive,inclusive',
            'default_invoice_template' => 'required|in:a4_standard,a4_detailed,a5_compact,thermal_80mm',
            'thermal_paper_width' => 'required|in:80mm,58mm',
        ]);

        $data['state_name'] = $states[$data['state_code']];

        $settingsData = [
            'tax_mode' => $data['tax_mode'],
            'gst_enabled' => $request->input('gst_enabled') ? '1' : '0',
            'allow_non_gst_billing' => $request->input('allow_non_gst_billing') ? '1' : '0',
            'allow_negative_stock' => $request->input('allow_negative_stock') ? '1' : '0',
            'default_invoice_template' => $data['default_invoice_template'],
            'thermal_paper_width' => $data['thermal_paper_width'],
            'low_stock_alert_enabled' => $request->input('low_stock_alert_enabled') ? '1' : '0',
        ];

        $this->service->updateBusiness(
            Auth::businessId(),
            $data,
            $settingsData,
            $request->file('logo')
        );

        // Update invoice sequence prefixes if submitted
        $seqPrefixes = $request->input('seq_prefix', []);
        $seqNumbers = $request->input('seq_next', []);
        if (is_array($seqPrefixes) && is_array($seqNumbers)) {
            $bizModel = new Business();
            foreach ($seqPrefixes as $seqId => $prefix) {
                $id = (int) $seqId;
                $nextNum = max(1, (int) ($seqNumbers[$seqId] ?? 1));
                $cleanPrefix = trim((string) $prefix);
                if ($id > 0 && $cleanPrefix !== '') {
                    $bizModel->updateInvoiceSequencePrefix($id, substr($cleanPrefix, 0, 20), $nextNum);
                }
            }
        }

        Session::flash('success', 'Business settings and configuration updated successfully.');
        $this->redirect('/settings/business');
    }
}
