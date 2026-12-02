<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalLine;
use App\Services\AccountingService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class CashController extends Controller
{
    public function __construct(private AccountingService $acc, private PaymentService $pay) {}

    public function index(Request $request)
    {
        $accounts = Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get()->each(fn ($a) => $a->bal = $this->acc->accountBalance($a->id));
        $selected = $accounts->firstWhere('id', (int) $request->query('account_id')) ?? $accounts->first();

        $lines = collect();
        if ($selected) {
            $lines = JournalLine::with('journal')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')->where('account_id', $selected->id)
                ->orderByDesc('journals.date')->orderByDesc('journal_lines.id')->select('journal_lines.*')->limit(40)->get();
        }

        return view('cash.index', ['accounts' => $accounts, 'selected' => $selected, 'lines' => $lines, 'total' => $accounts->sum('bal')]);
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'from_id' => ['required', 'exists:accounts,id'], 'to_id' => ['required', 'exists:accounts,id', 'different:from_id'],
            'amount' => ['required', 'numeric', 'gt:0'], 'date' => ['required', 'date', 'before_or_equal:today'], 'notes' => ['nullable', 'string', 'max:150'],
        ], [], ['from_id' => 'akun asal', 'to_id' => 'akun tujuan', 'amount' => 'jumlah']);
        $this->pay->cashTransfer((int) $data['from_id'], (int) $data['to_id'], (float) $data['amount'], $data['date'], $data['notes'] ?? null);

        return back()->with('success', 'Transfer kas berhasil dicatat.');
    }
}
