<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\AccountingService;
use App\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $svc) {}

    public function index()
    {
        $runs = PayrollRun::orderByDesc('period')->paginate(12);

        return view('hr.payroll.index', ['runs' => $runs, 'canManage' => auth()->user()->can('hr.manage'), 'nextPeriod' => now()->format('Y-m')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-\d{2}$/'], 'pay_date' => ['required', 'date'], 'notes' => ['nullable', 'string', 'max:250']], [], ['period' => 'periode', 'pay_date' => 'tanggal gaji']);
        $run = $this->svc->generate($data['period'], $data['pay_date'], $data['notes'] ?? null);

        return redirect()->route('payroll.show', $run)->with('success', 'Payroll '.$run->periodLabel().' dibuat. Periksa rincian lalu setujui.');
    }

    public function show(PayrollRun $run)
    {
        $run->load(['payslips.employee.department', 'paidFrom']);

        return view('hr.payroll.show', [
            'run' => $run, 'canManage' => auth()->user()->can('hr.manage'), 'canFinance' => auth()->user()->can('finance.manage'),
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get()->each(fn ($a) => $a->bal = app(AccountingService::class)->accountBalance($a->id)),
        ]);
    }

    public function approve(PayrollRun $run)
    {
        $this->svc->approve($run);

        return back()->with('success', 'Payroll disetujui dan jurnal beban gaji diposting.');
    }

    public function pay(Request $request, PayrollRun $run)
    {
        $data = $request->validate(['account_id' => ['required', 'exists:accounts,id']], [], ['account_id' => 'akun kas / bank']);
        $this->svc->pay($run, (int) $data['account_id']);

        return back()->with('success', 'Pembayaran gaji dicatat.');
    }

    public function destroy(PayrollRun $run)
    {
        $this->svc->deleteDraft($run);

        return redirect()->route('payroll.index')->with('success', 'Payroll draft dihapus.');
    }

    public function bonus(Request $request, Payslip $payslip)
    {
        $data = $request->validate(['bonus' => ['required', 'numeric', 'min:0']]);
        $this->svc->updateBonus($payslip, (float) $data['bonus']);

        return back()->with('success', 'Bonus diperbarui dan gaji dihitung ulang.');
    }

    public function slip(Payslip $payslip)
    {
        $payslip->load(['employee.department', 'employee.position', 'run']);

        return view('hr.payroll.slip', ['slip' => $payslip, 'pdf' => false]);
    }

    public function slipPdf(Payslip $payslip)
    {
        $payslip->load(['employee.department', 'employee.position', 'run']);
        activity('other', "Mengunduh slip gaji {$payslip->employee->name} {$payslip->run->period}");

        return Pdf::loadView('hr.payroll.slip', ['slip' => $payslip, 'pdf' => true])->setPaper('a5', 'landscape')->download('slip-gaji-'.$payslip->employee->code.'-'.$payslip->run->period.'.pdf');
    }
}
