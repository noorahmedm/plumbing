<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Services\ExpenseService;

final class ExpenseController extends Controller
{
    private ExpenseService $expenses;

    public function __construct()
    {
        $this->expenses = new ExpenseService();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $this->view('accounting/expenses', [
            'title' => 'Expense Management',
            'currentPath' => '/expenses',
            'categories' => $this->expenses->listCategories($bizId),
            'expenses' => $this->expenses->listExpenses($bizId),
        ]);
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'expense_category_id' => 'required|integer',
            'expense_date' => 'required|min:10|max:10',
            'payee_name' => 'required|min:2|max:150',
            'payment_mode' => 'required|in:cash,bank,upi,cheque,card',
            'amount' => 'required|numeric',
            'tax_amount' => 'nullable|numeric',
            'notes' => 'nullable|max:255',
        ]);
        $payload = array_merge($request->all(), $data);
        $this->expenses->recordExpense(Auth::businessId(), $payload);
        Session::flash('success', 'Expense recorded and accounting voucher posted.');
        $this->redirect('/expenses');
    }
}
