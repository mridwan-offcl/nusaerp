<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Budget;
use App\Models\JournalLine;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', date('Y'));
        $accounts = Account::where('type', 'expense')->where('category', 'opex')->orderBy('code')->get();
        $budgets = Budget::where('year', $year)->get()->groupBy('account_id')->map(fn ($g) => $g->keyBy('month')->map->amount);

        $actuals = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->whereIn('account_id', $accounts->pluck('id'))->whereYear('journals.date', $year)
            ->selectRaw('account_id, MONTH(journals.date) as m, SUM(debit - credit) as amt')->groupBy('account_id', 'm')->get()
            ->groupBy('account_id')->map(fn ($g) => $g->keyBy('m')->map(fn ($r) => (float) $r->amt));

        $rows = $accounts->map(fn ($a) => [
            'account' => $a,
            'budget' => collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => (float) ($budgets[$a->id][$m] ?? 0)])->all(),
            'actual' => collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => (float) ($actuals[$a->id][$m] ?? 0)])->all(),
        ]);

        return view('budgets.index', ['year' => $year, 'rows' => $rows, 'canManage' => auth()->user()->can('finance.manage')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'], 'budget' => ['required', 'array'], 'budget.*' => ['array'], 'budget.*.*' => ['nullable', 'numeric', 'min:0'],
        ]);
        $valid = Account::where('type', 'expense')->pluck('id')->all();
        foreach ($data['budget'] as $accountId => $months) {
            if (! in_array((int) $accountId, $valid, true)) {
                continue;
            }
            foreach ($months as $m => $amount) {
                if ($m < 1 || $m > 12) {
                    continue;
                }
                Budget::updateOrCreate(['account_id' => $accountId, 'year' => $data['year'], 'month' => $m], ['amount' => (float) $amount]);
            }
        }
        activity('update', 'Memperbarui anggaran tahun '.$data['year']);

        return back()->with('success', 'Anggaran berhasil disimpan.');
    }
}
