<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Pembukuan double-entry: setiap jurnal wajib seimbang (debit = kredit). */
class AccountingService
{
    /** Akun sistem yang dipakai jurnal otomatis. */
    public const CASH = '1-1100';
    public const AR = '1-1300';
    public const INVENTORY = '1-1400';
    public const VAT_IN = '1-1500';
    public const AP = '2-1100';
    public const GRNI = '2-1200';
    public const VAT_OUT = '2-1300';
    public const PAYROLL_PAYABLE = '2-1400';
    public const BPJS_PAYABLE = '2-1500';
    public const TAX_PAYABLE = '2-1600';
    public const CAPITAL = '3-1000';
    public const SALES = '4-1000';
    public const SALES_RETURN = '4-1100';
    public const COGS = '5-1000';
    public const STOCK_DIFF = '5-1100';
    public const SALARY = '6-1000';

    /**
     * @param  array<int, array{account: string|int, debit?: float, credit?: float, memo?: string}>  $lines
     */
    public function post(mixed $date, string $description, array $lines, ?string $sourceType = null, ?int $sourceId = null): Journal
    {
        $date = Carbon::parse($date);
        $this->assertOpen($date);

        $clean = [];
        $debit = $credit = 0.0;
        foreach ($lines as $l) {
            $d = round((float) ($l['debit'] ?? 0), 2);
            $c = round((float) ($l['credit'] ?? 0), 2);
            if ($d < 0 || $c < 0) {
                throw new BusinessException('Nilai debit / kredit tidak boleh negatif.');
            }
            if ($d == 0.0 && $c == 0.0) {
                continue;
            }
            if ($d > 0 && $c > 0) {
                throw new BusinessException('Satu baris jurnal tidak boleh berisi debit dan kredit sekaligus.');
            }
            $accountId = is_int($l['account']) ? $l['account'] : Account::byCode($l['account'])->id;
            $clean[] = ['account_id' => $accountId, 'debit' => $d, 'credit' => $c, 'memo' => $l['memo'] ?? null];
            $debit += $d;
            $credit += $c;
        }

        if (count($clean) < 2) {
            throw new BusinessException('Jurnal minimal memiliki dua baris.');
        }
        if (abs($debit - $credit) > 0.009) {
            throw new BusinessException('Jurnal tidak seimbang (debit '.rupiah($debit).' ≠ kredit '.rupiah($credit).').');
        }

        return DB::transaction(function () use ($date, $description, $clean, $sourceType, $sourceId) {
            $journal = Journal::create([
                'number' => NumberService::next('JU', $date), 'date' => $date->toDateString(),
                'description' => mb_substr($description, 0, 250), 'source_type' => $sourceType, 'source_id' => $sourceId,
                'status' => 'posted', 'user_id' => auth()->id(),
            ]);
            $journal->lines()->createMany($clean);

            return $journal;
        });
    }

    /** Jurnal pembalik (koreksi/pembatalan). Jurnal asli ditandai 'reversed'. */
    public function reverse(Journal $journal, ?string $reason = null, mixed $date = null): Journal
    {
        if ($journal->status === 'reversed' || $journal->reversal_of) {
            throw new BusinessException('Jurnal ini sudah dibalik atau merupakan jurnal pembalik.');
        }

        return DB::transaction(function () use ($journal, $reason, $date) {
            $date = Carbon::parse($date ?? $journal->date);
            $this->assertOpen($date);
            $rev = Journal::create([
                'number' => NumberService::next('JU', $date), 'date' => $date->toDateString(),
                'description' => mb_substr('Pembalik '.$journal->number.($reason ? ' — '.$reason : ''), 0, 250),
                'source_type' => $journal->source_type, 'source_id' => $journal->source_id,
                'status' => 'posted', 'reversal_of' => $journal->id, 'user_id' => auth()->id(),
            ]);
            foreach ($journal->lines as $l) {
                $rev->lines()->create(['account_id' => $l->account_id, 'debit' => $l->credit, 'credit' => $l->debit, 'memo' => $l->memo]);
            }
            $journal->update(['status' => 'reversed']);

            return $rev;
        });
    }

    /** Balik semua jurnal aktif milik suatu dokumen sumber. */
    public function reverseSource(string $sourceType, int $sourceId, ?string $reason = null, mixed $date = null): void
    {
        Journal::where('source_type', $sourceType)->where('source_id', $sourceId)->whereNull('reversal_of')->where('status', 'posted')
            ->get()->each(fn ($j) => $this->reverse($j, $reason, $date));
    }

    public function assertOpen(Carbon $date): void
    {
        $lock = setting('lock_date');
        if ($lock && $date->lte(Carbon::parse($lock))) {
            throw new BusinessException('Periode sampai '.tgl($lock).' sudah dikunci. Transaksi bertanggal '.tgl($date).' tidak dapat diposting.');
        }
    }

    /**
     * Saldo per akun pada rentang tanggal. Mengembalikan koleksi [account, debit, credit, balance] (balance sesuai saldo normal).
     */
    public function balances(?string $from, ?string $to, ?array $types = null)
    {
        $rows = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->when($from, fn ($q) => $q->where('journals.date', '>=', $from))
            ->when($to, fn ($q) => $q->where('journals.date', '<=', $to))
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.debit) as debit, SUM(journal_lines.credit) as credit')
            ->get()->keyBy('account_id');

        return Account::query()->when($types, fn ($q) => $q->whereIn('type', $types))->orderBy('code')->get()->map(function (Account $a) use ($rows) {
            $r = $rows->get($a->id);
            $d = (float) ($r->debit ?? 0);
            $c = (float) ($r->credit ?? 0);

            return (object) [
                'account' => $a, 'debit' => $d, 'credit' => $c,
                'balance' => $a->normal() === 'debit' ? $d - $c : $c - $d,
            ];
        });
    }

    public function accountBalance(string|int $account, ?string $asOf = null): float
    {
        $acc = is_int($account) ? Account::findOrFail($account) : Account::byCode($account);
        $r = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journal_lines.account_id', $acc->id)->when($asOf, fn ($q) => $q->where('journals.date', '<=', $asOf))
            ->selectRaw('COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')->first();

        return round($acc->normal() === 'debit' ? $r->d - $r->c : $r->c - $r->d, 2);
    }
}
