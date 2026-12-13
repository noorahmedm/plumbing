<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Services\CatalogMasterService;

final class CatalogController extends Controller
{
    private CatalogMasterService $service;

    public function __construct()
    {
        $this->service = new CatalogMasterService();
    }

    public function masters(Request $request): never
    {
        $masters = $this->service->getAllMasters(Auth::businessId());
        $this->view('catalog/masters', [
            'title' => 'Categories, Brands, Units & GST',
            'currentPath' => '/catalog/masters',
            'masters' => $masters,
        ]);
    }

    public function storeCategory(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:120',
            'parent_id' => 'nullable|integer',
            'code' => 'nullable|max:30',
            'description' => 'nullable|max:255',
        ]);
        $this->service->createCategory(Auth::businessId(), $data);
        Session::flash('success', "Category '{$data['name']}' added.");
        $this->redirect('/catalog/masters');
    }

    public function storeBrand(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:120',
            'description' => 'nullable|max:255',
        ]);
        $this->service->createBrand(Auth::businessId(), $data);
        Session::flash('success', "Brand '{$data['name']}' added.");
        $this->redirect('/catalog/masters');
    }

    public function storeUnit(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'code' => 'required|alpha_dash|min:1|max:20',
            'name' => 'required|min:2|max:80',
        ]);
        $data['allow_decimal'] = $request->input('allow_decimal') ? 1 : 0;
        $this->service->createUnit(Auth::businessId(), $data);
        Session::flash('success', "Unit '{$data['code']}' added.");
        $this->redirect('/catalog/masters');
    }

    public function storeTaxRate(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'name' => 'required|min:2|max:80',
            'rate_percent' => 'required|numeric',
            'effective_from' => 'required|min:10|max:10',
        ]);
        $this->service->createTaxRate(Auth::businessId(), $data);
        Session::flash('success', "Tax slab '{$data['name']}' added.");
        $this->redirect('/catalog/masters');
    }
}
