<?php
declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Product;
use App\Services\CatalogMasterService;
use App\Services\ProductService;
use App\Services\UnitConversionService;

final class ProductController extends Controller
{
    private Product $products;
    private CatalogMasterService $masters;
    private ProductService $service;

    public function __construct()
    {
        $this->products = new Product();
        $this->masters = new CatalogMasterService();
        $this->service = new ProductService();
    }

    public function categories(Request $request): never
    {
        $data = $this->masters->getAllMasters(Auth::businessId())['categories'];
        $this->json($data, 'Categories fetched.');
    }

    public function brands(Request $request): never
    {
        $data = $this->masters->getAllMasters(Auth::businessId())['brands'];
        $this->json($data, 'Brands fetched.');
    }

    public function units(Request $request): never
    {
        $data = $this->masters->getAllMasters(Auth::businessId())['units'];
        $this->json($data, 'Units fetched.');
    }

    public function taxRates(Request $request): never
    {
        $data = $this->masters->getAllMasters(Auth::businessId())['tax_rates'];
        $this->json($data, 'Tax rates fetched.');
    }

    public function index(Request $request): never
    {
        $filters = [
            'q' => $request->query('q', ''),
            'category_id' => $request->query('category_id', ''),
            'brand_id' => $request->query('brand_id', ''),
            'is_cuttable_pipe' => $request->query('is_cuttable_pipe', ''),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 25)));

        $result = $this->products->paginate(Auth::businessId(), $filters, $page, $perPage);
        $this->json($result['items'], 'Products fetched.', 200, [
            'total' => $result['total'],
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'last_page' => $result['last_page'],
        ]);
    }

    public function show(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $product = $this->products->findFull(Auth::businessId(), $id);
        if ($product === null) {
            throw new NotFoundException('Product not found.');
        }
        $this->json($product, 'Product details fetched.');
    }

    public function byBarcode(Request $request, array $params): never
    {
        $code = (string) ($params['code'] ?? '');
        $item = $this->products->findByBarcode(Auth::businessId(), $code);
        if ($item === null) {
            throw new NotFoundException('No product found for barcode: ' . $code);
        }
        $this->json($item, 'Barcode lookup successful.');
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:180',
            'category_id' => 'required|integer',
            'brand_id' => 'nullable|integer',
            'base_unit_id' => 'required|integer',
            'tax_rate_id' => 'required|integer',
            'hsn_code' => 'nullable|max:16',
            'standard_length' => 'nullable|numeric',
        ]);

        $payload = array_merge($request->all(), $data);
        $productId = $this->service->createProduct(Auth::businessId(), $payload);
        $product = $this->products->findFull(Auth::businessId(), $productId);
        $this->json($product, 'Product created.', 201);
    }

    public function convertUnit(Request $request, array $params): never
    {
        $productId = (int) ($params['id'] ?? 0);
        $data = Validator::make($request->all(), [
            'qty' => 'required|numeric',
            'from_unit_id' => 'required|integer',
            'to_unit_id' => 'required|integer',
        ]);

        $converter = new UnitConversionService();
        $converted = $converter->convert(
            $productId,
            (string) $data['qty'],
            (int) $data['from_unit_id'],
            (int) $data['to_unit_id']
        );

        $this->json([
            'product_id' => $productId,
            'input_qty' => $converter->normalizeDecimal($data['qty'], 4),
            'from_unit_id' => (int) $data['from_unit_id'],
            'to_unit_id' => (int) $data['to_unit_id'],
            'converted_qty' => $converted,
        ], 'Unit converted.');
    }
}
