<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Payslip;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    /** PTKP tahunan (Rp) per status. */
    public const PTKP = ['TK0' => 54000000, 'K0' => 58500000, 'K1' => 63000000, 'K2' => 67500000, 'K3' => 72000000];

    public function __construct(private AccountingService $acc) {}

    public function generate(string $period, mixed $payDate, ?string $notes = null): PayrollRun
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            throw new BusinessException('Periode tidak valid.');
        }

        return DB::transaction(function () use ($period, $payDate, $notes) {
            if (PayrollRun::where('period', $period)->exists()) {
                throw new BusinessException('Payroll periode '.tgl($period.'-01', 'F Y').' sudah ada.');
            }
            $run = PayrollRun::create([
                'number' => NumberService::next('PAYR', $period.'-01'), 'period' => $period, 'pay_date' => Carbon::parse($payDate)->toDateString(),
                'status' => 'draft', 'notes' => $notes, 'user_id' => auth()->id(),
            ]);
            $employees = Employee::where('is_active', true)->where('status', '!=', 'resigned')
                ->whereDate('join_date', '<=', Carbon::parse($period.'-01')->endOfMonth())->get();
            if ($employees->isEmpty()) {
                throw new BusinessException('Tidak ada karyawan aktif untuk digaji.');
            }
            foreach ($employees as $e) {
                $run->payslips()->create($this->calculate($e, $period, 0));
            }
            $this->recalcTotals($run);
            activity('create', "Membuat payroll {$run->number} periode {$period}", null);

            return $run;
        });
    }

    /** Hitung komponen gaji satu karyawan. */
    public function calculate(Employee $e, string $period, float $bonus): array
    {
        $start = $period.'-01';
        $end = Carbon::parse($start)->endOfMonth()->toDateString();
        $att = $e->attendances()->whereBetween('date', [$start, $end])->get();

        $workDays = (int) setting('work_days_per_month', 22);
        $absent = $att->whereIn('status', ['absent'])->count();
        $unpaid = $e->leaves()->where('type', 'unpaid')->where('status', 'approved')->whereBetween('from_date', [$start, $end])->sum('days');
        $absentDays = (int) $absent + (int) $unpaid;

        $basic = (float) $e->basic_salary;
        $allowance = (float) $e->allowanceTotal();
        $overtime = round(($att->sum('overtime_minutes') / 60) * (float) setting('overtime_rate', 20000), 2);
        $gross = round($basic + $allowance + $overtime + $bonus, 2);
        $absence = $workDays > 0 ? round(min($basic, $basic / $workDays * $absentDays), 2) : 0.0;
        $bpjsHealth = round(min($basic, 12000000) * (float) setting('bpjs_health_rate', 1) / 100, 2);
        $bpjsLabor = round(min($basic, 10042300) * (float) setting('bpjs_labor_rate', 2) / 100, 2);
        $tax = $this->monthlyTax($gross - $absence, $bpjsHealth + $bpjsLabor, $e->marital_status);
        $deduction = round($bpjsHealth + $bpjsLabor + $tax + $absence, 2);

        return [
            'employee_id' => $e->id, 'basic' => $basic, 'allowance' => $allowance, 'overtime' => $overtime, 'bonus' => $bonus, 'gross' => $gross,
            'bpjs_health' => $bpjsHealth, 'bpjs_labor' => $bpjsLabor, 'tax' => $tax, 'absence_deduction' => $absence, 'other_deduction' => 0,
            'deduction' => $deduction, 'net' => round($gross - $deduction, 2), 'work_days' => $workDays, 'absent_days' => $absentDays,
        ];
    }

    /** Estimasi PPh 21 bulanan (tarif progresif UU HPP, disederhanakan). */
    public function monthlyTax(float $monthlyGross, float $monthlyBpjs, string $marital): float
    {
        $annualGross = $monthlyGross * 12;
        $jobCost = min($annualGross * 0.05, 6000000);
        $taxable = $annualGross - $jobCost - ($monthlyBpjs * 12) - (self::PTKP[$marital] ?? self::PTKP['TK0']);
        if ($taxable <= 0) {
            return 0.0;
        }
        $tax = 0.0;
        $remaining = $taxable;
        foreach ([[60000000, 0.05], [190000000, 0.15], [250000000, 0.25], [4500000000, 0.30], [PHP_INT_MAX, 0.35]] as [$band, $rate]) {
            $part = min($remaining, $band);
            $tax += $part * $rate;
            $remaining -= $part;
            if ($remaining <= 0) {
                break;
            }
        }

        return round($tax / 12, 2);
    }

    public function updateBonus(Payslip $slip, float $bonus): void
    {
        DB::transaction(function () use ($slip, $bonus) {
            $run = PayrollRun::whereKey($slip->payroll_run_id)->lockForUpdate()->firstOrFail();
            if ($run->status !== 'draft') {
                throw new BusinessException('Payroll yang sudah disetujui tidak dapat diubah.');
            }
            if ($bonus < 0) {
                throw new BusinessException('Bonus tidak boleh negatif.');
            }
            $slip->update($this->calculate($slip->employee, $run->period, $bonus));
            $this->recalcTotals($run);
        });
    }

    public function recalcTotals(PayrollRun $run): void
    {
        $run->update([
            'total_gross' => $run->payslips()->sum('gross'), 'total_deduction' => $run->payslips()->sum('deduction'), 'total_net' => $run->payslips()->sum('net'),
        ]);
    }

    public function approve(PayrollRun $run): PayrollRun
    {
        return DB::transaction(function () use ($run) {
            $run = PayrollRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            if ($run->status !== 'draft') {
                throw new BusinessException('Payroll sudah disetujui.');
            }
            $this->recalcTotals($run);
            $s = $run->payslips();
            $expense = round($s->sum('gross') - $s->sum('absence_deduction'), 2);
            $bpjs = round($s->sum('bpjs_health') + $s->sum('bpjs_labor'), 2);
            $tax = round($s->sum('tax'), 2);
            $net = round($s->sum('net'), 2);
            $this->acc->post($run->pay_date, "Beban gaji {$run->periodLabel()} ({$run->number})", [
                ['account' => AccountingService::SALARY, 'debit' => $expense],
                ['account' => AccountingService::PAYROLL_PAYABLE, 'credit' => $net],
                ['account' => AccountingService::BPJS_PAYABLE, 'credit' => $bpjs],
                ['account' => AccountingService::TAX_PAYABLE, 'credit' => $tax],
            ], 'payroll', $run->id);
            $run->update(['status' => 'approved']);
            activity('approve', "Menyetujui payroll {$run->number}", null);

            return $run;
        });
    }

    public function pay(PayrollRun $run, int $accountId): PayrollRun
    {
        return DB::transaction(function () use ($run, $accountId) {
            $run = PayrollRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            if ($run->status !== 'approved') {
                throw new BusinessException('Payroll harus disetujui sebelum dibayar.');
            }
            $cash = Account::where('is_cash', true)->where('is_active', true)->findOrFail($accountId);
            if ($this->acc->accountBalance($cash->id) < (float) $run->total_net) {
                throw new BusinessException("Saldo {$cash->name} tidak mencukupi untuk membayar gaji ".rupiah($run->total_net).'.');
            }
            $this->acc->post($run->pay_date, "Pembayaran gaji {$run->periodLabel()} ({$run->number})", [
                ['account' => AccountingService::PAYROLL_PAYABLE, 'debit' => $run->total_net],
                ['account' => $cash->id, 'credit' => $run->total_net],
            ], 'payroll_payment', $run->id);
            $run->update(['status' => 'paid', 'paid_from_account_id' => $cash->id]);
            activity('update', "Membayar gaji {$run->number}", null);

            return $run;
        });
    }

    public function deleteDraft(PayrollRun $run): void
    {
        if ($run->status !== 'draft') {
            throw new BusinessException('Hanya payroll draft yang dapat dihapus.');
        }
        $run->delete();
        activity('delete', "Menghapus payroll draft {$run->number}", null);
    }
}
