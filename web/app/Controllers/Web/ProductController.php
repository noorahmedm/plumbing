<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Product;
use App\Services\CatalogMasterService;
use App\Services\GstService;
use App\Services\ProductService;
use App\Services\UnitConversionService;

final class ProductController extends Controller
{
    private Product $products;
    private ProductService $productService;
    private CatalogMasterService $masters;

    public function __construct()
    {
        $this->products = new Product();
        $this->productService = new ProductService();
        $this->masters = new CatalogMasterService();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $filters = [
            'q' => $request->query('q', ''),
            'category_id' => $request->query('category_id', ''),
            'brand_id' => $request->query('brand_id', ''),
            'is_cuttable_pipe' => $request->query('is_cuttable_pipe', ''),
        ];
        $page = max(1, (int) $request->query('page', 1));

        $result = $this->products->paginate($bizId, $filters, $page, 20);
        $masterData = $this->masters->getAllMasters($bizId);

        $this->view('products/index', [
            'title' => 'Product Catalog',
            'currentPath' => '/products',
            'pagination' => $result,
            'filters' => $filters,
            'categories' => $masterData['categories'],
            'brands' => $masterData['brands'],
            'units' => $masterData['units'],
            'taxRates' => $masterData['tax_rates'],
        ]);
    }

    public function create(Request $request): never
    {
        $bizId = Auth::businessId();
        $masterData = $this->masters->getAllMasters($bizId);

        $this->view('products/form', [
            'title' => 'Add New Product',
            'currentPath' => '/products',
            'product' => null,
            'masters' => $masterData,
            'actionUrl' => '/products',
        ]);
    }

    public function store(Request $request): never
    {
        $data = $this->validateProductRequest($request);
        $productId = $this->productService->createProduct(
            Auth::businessId(),
            $data,
            $request->file('image')
        );

        Session::flash('success', "Product '{$data['name']}' created successfully.");
        $this->redirect('/products/' . $productId);
    }

    public function show(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $id = (int) ($params['id'] ?? 0);
        $product = $this->products->findFull($bizId, $id);
        if ($product === null) {
            throw new NotFoundException('Product not found.');
        }

        // Unit conversion & GST preview calculation
        $converter = new UnitConversionService();
        $gst = new GstService();
        $conversionMatrix = [];
        foreach ($product['units'] as $pu) {
            $factor = $converter->getConversionFactor($id, (int) $pu['unit_id']);
            $conversionMatrix[] = [
                'unit_code' => $pu['unit_code'],
                'unit_name' => $pu['unit_name'],
                'factor_to_base' => $factor,
                'one_base_equals' => $converter->fromBaseUnit($id, '1.0000', (int) $pu['unit_id']),
            ];
        }

        $defaultVariant = $product['variants'][0] ?? null;
        $gstPreview = $defaultVariant
            ? $gst->calculateLine(1, $defaultVariant['retail_price'], 0, $product['gst_rate'], false, (bool) $product['tax_inclusive'])
            : null;

        $this->view('products/show', [
            'title' => $product['name'],
            'currentPath' => '/products',
            'product' => $product,
            'conversionMatrix' => $conversionMatrix,
            'gstPreview' => $gstPreview,
        ]);
    }

    public function edit(Request $request, array $params): never
    {
        $bizId = Auth::businessId();
        $id = (int) ($params['id'] ?? 0);
        $product = $this->products->findFull($bizId, $id);
        if ($product === null) {
            throw new NotFoundException('Product not found.');
        }

        $masterData = $this->masters->getAllMasters($bizId);
        $this->view('products/form', [
            'title' => 'Edit: ' . $product['name'],
            'currentPath' => '/products',
            'product' => $product,
            'masters' => $masterData,
            'actionUrl' => '/products/' . $id . '/update',
        ]);
    }

    public function update(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->validateProductRequest($request);
        $this->productService->updateProduct(
            Auth::businessId(),
            $id,
            $data,
            $request->file('image')
        );

        Session::flash('success', "Product '{$data['name']}' updated.");
        $this->redirect('/products/' . $id);
    }

    private function validateProductRequest(Request $request): array
    {
        $base = Validator::make($request->all(), [
            'name' => 'required|min:2|max:180',
            'category_id' => 'required|integer',
            'brand_id' => 'nullable|integer',
            'base_unit_id' => 'required|integer',
            'tax_rate_id' => 'required|integer',
            'hsn_code' => 'nullable|max:16',
            'model' => 'nullable|max:80',
            'material' => 'nullable|max:80',
            'grade' => 'nullable|max:60',
            'pressure_rating' => 'nullable|max:60',
            'standard_length' => 'nullable|numeric',
            'description' => 'nullable|max:2000',
        ]);

        $base['is_cuttable_pipe'] = $request->input('is_cuttable_pipe') ? 1 : 0;
        $base['tax_inclusive'] = $request->input('tax_inclusive') ? 1 : 0;
        $base['track_inventory'] = $request->input('track_inventory') ? 1 : 0;
        $base['is_active'] = $request->input('is_active', '1') ? 1 : 0;
        $base['variants'] = $request->input('variants', []);
        $base['unit_conversions'] = $request->input('unit_conversions', []);

        return $base;
    }
}
