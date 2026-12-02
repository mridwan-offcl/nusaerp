<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Expense;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(private PaymentService $svc) {}

    public function index(Request $request)
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $base = Expense::where('status', 'posted')->whereBetween('date', [$from, $to])->when($request->account_id, fn ($q, $v) => $q->where('expense_account_id', $v));

        $byAccount = (clone $base)->selectRaw('expense_account_id, SUM(amount) as total')->groupBy('expense_account_id')->get()
            ->map(fn ($r) => ['name' => Account::find($r->expense_account_id)?->name, 'total' => (float) $r->total])->sortByDesc('total')->values();

        $expenses = Expense::with(['expenseAccount', 'paidFrom', 'user'])->whereBetween('date', [$from, $to])
            ->when($request->account_id, fn ($q, $v) => $q->where('expense_account_id', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x->where('number', 'like', "%{$v}%")->orWhere('payee', 'like', "%{$v}%")->orWhere('description', 'like', "%{$v}%")))
            ->latest('date')->latest('id')->paginate(15)->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses, 'from' => $from, 'to' => $to, 'total' => (float) (clone $base)->sum('amount'), 'byAccount' => $byAccount,
            'expenseAccounts' => Account::where('type', 'expense')->where('is_active', true)->orderBy('code')->get(),
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'], 'expense_account_id' => ['required', 'exists:accounts,id'], 'paid_from_account_id' => ['required', 'exists:accounts,id'],
            'payee' => ['nullable', 'string', 'max:150'], 'amount' => ['required', 'numeric', 'gt:0'], 'description' => ['nullable', 'string', 'max:255'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
        ], [], ['expense_account_id' => 'akun biaya', 'paid_from_account_id' => 'dibayar dari', 'amount' => 'jumlah']);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $folder = public_path('uploads/receipts');
            if (! is_dir($folder)) {
                mkdir($folder, 0775, true);
            }
            $name = \Illuminate\Support\Str::random(20).'.'.$file->guessExtension();
            $file->move($folder, $name);
            $data['attachment'] = 'receipts/'.$name;
        }
        $expense = $this->svc->expense($data);

        return back()->with('success', "Biaya {$expense->number} berhasil dicatat.");
    }

    public function void(Expense $expense)
    {
        $this->svc->voidExpense($expense);

        return back()->with('success', 'Biaya dibatalkan dan jurnal dibalik.');
    }
}
