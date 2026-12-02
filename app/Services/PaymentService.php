<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Pembayaran faktur (piutang / hutang), biaya operasional, dan transfer antar kas. */
class PaymentService
{
    public function __construct(private AccountingService $acc, private DocumentService $docs) {}

    public function record(Document $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $doc = Document::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! $doc->isInvoice() || ! in_array($doc->status, ['open', 'partial'], true)) {
                throw new BusinessException('Faktur ini tidak dapat menerima pembayaran.');
            }
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw new BusinessException('Jumlah pembayaran harus lebih dari 0.');
            }
            if ($amount > $doc->outstanding() + 0.009) {
                throw new BusinessException('Jumlah pembayaran melebihi sisa tagihan ('.rupiah($doc->outstanding()).').');
            }
            $account = Account::where('is_cash', true)->where('is_active', true)->find($data['account_id'] ?? 0);
            if (! $account) {
                throw new BusinessException('Pilih akun kas / bank yang valid.');
            }

            $in = $doc->type === 'sales_invoice';
            if (! $in && $this->acc->accountBalance($account->id) < $amount) {
                throw new BusinessException("Saldo {$account->name} (".rupiah($this->acc->accountBalance($account->id)).') tidak mencukupi untuk pembayaran ini.');
            }
            $date = Carbon::parse($data['date'] ?? today());
            $pay = Payment::create([
                'number' => NumberService::next($in ? 'RCV' : 'PAY', $date), 'direction' => $in ? 'in' : 'out', 'date' => $date->toDateString(),
                'document_id' => $doc->id, 'account_id' => $account->id, 'amount' => $amount, 'method' => $data['method'] ?? 'transfer',
                'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null, 'status' => 'posted', 'user_id' => auth()->id(),
            ]);

            $party = $in ? $doc->customer?->name : $doc->supplier?->name;
            $this->acc->post($date, ($in ? 'Penerimaan' : 'Pembayaran')." {$doc->number} ({$party})", $in
                ? [['account' => $account->id, 'debit' => $amount], ['account' => AccountingService::AR, 'credit' => $amount]]
                : [['account' => AccountingService::AP, 'debit' => $amount], ['account' => $account->id, 'credit' => $amount]],
                'payment', $pay->id);

            $doc->update(['paid' => round($doc->paid + $amount, 2)]);
            $this->docs->refreshInvoiceStatus($doc);
            activity('create', ($in ? 'Mencatat penerimaan ' : 'Mencatat pembayaran ').rupiah($amount)." untuk {$doc->number}", $pay);

            return $pay;
        });
    }

    public function void(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'void') {
                throw new BusinessException('Pembayaran ini sudah dibatalkan.');
            }
            $doc = Document::whereKey($payment->document_id)->lockForUpdate()->firstOrFail();
            $this->acc->reverseSource('payment', $payment->id, 'Pembatalan pembayaran');
            $payment->update(['status' => 'void']);
            $doc->update(['paid' => max(0, round($doc->paid - $payment->amount, 2))]);
            if ($doc->status !== 'void') {
                $this->docs->refreshInvoiceStatus($doc);
            }
            activity('delete', "Membatalkan pembayaran {$payment->number}", $payment);

            return $payment;
        });
    }

    public function expense(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw new BusinessException('Jumlah biaya harus lebih dari 0.');
            }
            $expAcc = Account::where('type', 'expense')->where('is_active', true)->findOrFail($data['expense_account_id']);
            $cash = Account::where('is_cash', true)->where('is_active', true)->findOrFail($data['paid_from_account_id']);
            if ($this->acc->accountBalance($cash->id) < $amount) {
                // saldo kas tidak boleh menjadi negatif
                throw new BusinessException("Saldo {$cash->name} (".rupiah($this->acc->accountBalance($cash->id)).') tidak mencukupi untuk biaya ini.');
            }
            $date = Carbon::parse($data['date'] ?? today());
            $exp = Expense::create([
                'number' => NumberService::next('EXP', $date), 'date' => $date->toDateString(), 'expense_account_id' => $expAcc->id,
                'paid_from_account_id' => $cash->id, 'payee' => $data['payee'] ?? null, 'amount' => $amount,
                'description' => $data['description'] ?? null, 'attachment' => $data['attachment'] ?? null, 'status' => 'posted', 'user_id' => auth()->id(),
            ]);
            $this->acc->post($date, "Biaya {$expAcc->name}".($exp->payee ? " — {$exp->payee}" : ''), [
                ['account' => $expAcc->id, 'debit' => $amount], ['account' => $cash->id, 'credit' => $amount],
            ], 'expense', $exp->id);
            activity('create', "Mencatat biaya {$exp->number} ".rupiah($amount), $exp);

            return $exp;
        });
    }

    public function voidExpense(Expense $expense): void
    {
        DB::transaction(function () use ($expense) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($expense->status === 'void') {
                throw new BusinessException('Biaya ini sudah dibatalkan.');
            }
            $this->acc->reverseSource('expense', $expense->id, 'Pembatalan biaya');
            $expense->update(['status' => 'void']);
            activity('delete', "Membatalkan biaya {$expense->number}", $expense);
        });
    }

    public function cashTransfer(int $fromId, int $toId, float $amount, mixed $date, ?string $notes): void
    {
        DB::transaction(function () use ($fromId, $toId, $amount, $date, $notes) {
            if ($fromId === $toId) {
                throw new BusinessException('Akun asal dan tujuan tidak boleh sama.');
            }
            $amount = round($amount, 2);
            if ($amount <= 0) {
                throw new BusinessException('Jumlah transfer harus lebih dari 0.');
            }
            $from = Account::where('is_cash', true)->findOrFail($fromId);
            $to = Account::where('is_cash', true)->findOrFail($toId);
            if ($this->acc->accountBalance($from->id) < $amount) {
                throw new BusinessException("Saldo {$from->name} tidak mencukupi.");
            }
            $j = $this->acc->post($date, "Transfer kas {$from->name} → {$to->name}".($notes ? " ({$notes})" : ''), [
                ['account' => $to->id, 'debit' => $amount], ['account' => $from->id, 'credit' => $amount],
            ], 'cash_transfer');
            activity('create', "Transfer kas {$from->name} → {$to->name} ".rupiah($amount), null);
        });
    }
}
