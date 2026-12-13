<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SalesService;

final class SalesController extends Controller
{
    private Sale $sales;
    private SalesService $service;

    public function __construct()
    {
        $this->sales = new Sale();
        $this->service = new SalesService();
    }

    public function pos(Request $request): never
    {
        $bizId = Auth::businessId();
        $pdo = Database::connection();

        // Build POS catalog payload with variants, stock, barcodes, and product-specific units
        $variants = $pdo->prepare("
            SELECT pv.id AS variant_id, pv.product_id, pv.sku, pv.variant_name, pv.retail_price, pv.wholesale_price,
                   pv.min_selling_price, p.name AS product_name, p.hsn_code, p.base_unit_id, p.is_cuttable_pipe,
                   p.tax_inclusive, c.name AS category_name, u.code AS base_unit_code, tr.rate_percent AS gst_rate,
                   (SELECT pb.barcode FROM product_barcodes pb WHERE pb.variant_id = pv.id ORDER BY pb.is_primary DESC LIMIT 1) AS barcode,
                   COALESCE((SELECT SUM(sb.quantity - sb.reserved_qty) FROM stock_balances sb WHERE sb.variant_id = pv.id), 0.0000) AS stock_qty
            FROM product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            INNER JOIN categories c ON c.id = p.category_id
            INNER JOIN units u ON u.id = p.base_unit_id
            INNER JOIN tax_rates tr ON tr.id = p.tax_rate_id
            WHERE pv.business_id = :bid AND p.is_active = 1 AND pv.is_active = 1
            ORDER BY p.name ASC, pv.id ASC
        ");
        $variants->execute(['bid' => $bizId]);
        $variantRows = $variants->fetchAll();

        $puStmt = $pdo->prepare("
            SELECT pu.product_id, pu.unit_id, pu.conversion_factor, u.code AS unit_code, u.name AS unit_name
            FROM product_units pu
            INNER JOIN units u ON u.id = pu.unit_id
            INNER JOIN products p ON p.id = pu.product_id
            WHERE p.business_id = :bid AND pu.variant_id IS NULL AND pu.is_sales_unit = 1
        ");
        $puStmt->execute(['bid' => $bizId]);
        $unitMap = [];
        foreach ($puStmt->fetchAll() as $pu) {
            $unitMap[(int) $pu['product_id']][] = $pu;
        }
        foreach ($variantRows as &$vr) {
            $vr['units'] = $unitMap[(int) $vr['product_id']] ?? [[
                'unit_id' => $vr['base_unit_id'],
                'conversion_factor' => '1.000000',
                'unit_code' => $vr['base_unit_code'],
            ]];
        }
        unset($vr);

        $this->view('sales/pos', [
            'title' => 'POS Billing Terminal',
            'currentPath' => '/pos',
            'business' => (new Business())->find($bizId),
            'customers' => (new Customer())->listWithBalances($bizId),
            'warehouses' => (new Warehouse())->listByBusiness($bizId, true),
            'posCatalog' => $variantRows,
        ]);
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'invoice_date' => 'required|min:10|max:10',
            'price_tier' => 'required|in:retail,wholesale',
            'sale_mode' => 'nullable|in:pos_retail,wholesale',
            'bill_discount' => 'nullable|numeric',
        ]);

        $payload = array_merge($request->all(), $data);
        $payload['is_gst'] = $request->input('is_gst', '1') ? 1 : 0;

        $saleId = $this->service->createSale(Auth::businessId(), $payload);
        Session::flash('success', 'Invoice generated and stock deducted atomically.');
        $this->redirect('/sales/' . $saleId);
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $this->view('sales/index', [
            'title' => 'Sales Invoices',
            'currentPath' => '/sales',
            'sales' => $this->sales->listByBusiness($bizId, $filters),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $id = (int) ($params['id'] ?? 0);
        $sale = $this->sales->findFull($bizId, $id);
        if ($sale === null) {
            throw new NotFoundException('Invoice not found.');
        }

        $this->view('sales/show', [
            'title' => 'Invoice ' . $sale['invoice_number'],
            'currentPath' => '/sales',
            'sale' => $sale,
            'business' => (new Business())->find($bizId),
        ]);
    }

    public function cancel(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $reason = trim((string) $request->input('reason', 'Cancelled by authorized user'));
        $this->service->cancelSale(Auth::businessId(), $id, $reason);
        Session::flash('warning', 'Invoice cancelled and inventory restored.');
        $this->redirect('/sales/' . $id);
    }

    public function quotations(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('sales/quotations', [
            'title' => 'Quotations & Estimates',
            'currentPath' => '/sales/quotations',
            'quotations' => $this->sales->listQuotations($bizId),
            'customers' => (new Customer())->listWithBalances($bizId),
            'variants' => (new InventoryService())->getStockOverview($bizId),
            'units' => (new Unit())->listByBusiness($bizId, true),
        ]);
    }

    public function storeQuotation(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'quotation_date' => 'required|min:10|max:10',
            'price_tier' => 'required|in:retail,wholesale',
        ]);
        $payload = array_merge($request->all(), $data);
        $this->service->createQuotation(Auth::businessId(), $payload);
        Session::flash('success', 'Quotation created.');
        $this->redirect('/sales/quotations');
    }

    public function returns(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('sales/returns', [
            'title' => 'Sales Returns & Credit Notes',
            'currentPath' => '/sales/returns',
            'returns' => $this->sales->listReturns($bizId),
            'sales' => $this->sales->listByBusiness($bizId, ['status' => 'posted']),
        ]);
    }

    public function storeReturn(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'sale_id' => 'required|integer',
            'return_date' => 'required|min:10|max:10',
            'refund_mode' => 'required|in:credit_adjustment,cash,upi,bank',
            'reason' => 'nullable|max:255',
        ]);
        $payload = array_merge($request->all(), $data);
        $payload['restock_inventory'] = $request->input('restock_inventory', '1') ? 1 : 0;

        $this->service->createSalesReturn(Auth::businessId(), $payload);
        Session::flash('success', 'Sales return and Credit Note posted.');
        $this->redirect('/sales/returns');
    }

    public function challans(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('sales/challans', [
            'title' => 'Delivery Challans',
            'currentPath' => '/sales/challans',
            'challans' => $this->sales->listChallans($bizId),
            'customers' => (new Customer())->listWithBalances($bizId),
            'warehouses' => (new Warehouse())->listByBusiness($bizId, true),
            'variants' => (new InventoryService())->getStockOverview($bizId),
            'units' => (new Unit())->listByBusiness($bizId, true),
        ]);
    }

    public function storeChallan(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'warehouse_id' => 'required|integer',
            'challan_date' => 'required|min:10|max:10',
            'vehicle_no' => 'nullable|max:40',
        ]);
        $payload = array_merge($request->all(), $data);
        $this->service->createDeliveryChallan(Auth::businessId(), $payload);
        Session::flash('success', 'Delivery challan created.');
        $this->redirect('/sales/challans');
    }
}
