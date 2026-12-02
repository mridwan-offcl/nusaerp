<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Document;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $svc) {}

    public function index(Request $request)
    {
        $payments = Payment::with(['document.customer', 'document.supplier', 'account', 'user'])
            ->when($request->direction, fn ($q, $v) => $q->where('direction', $v))
            ->when($request->account_id, fn ($q, $v) => $q->where('account_id', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x->where('number', 'like', "%{$v}%")->orWhere('reference', 'like', "%{$v}%")->orWhereHas('document', fn ($d) => $d->where('number', 'like', "%{$v}%"))))
            ->latest('date')->latest('id')->paginate($this->perPage())->withQueryString();

        $sum = Payment::where('status', 'posted')->selectRaw("COALESCE(SUM(CASE WHEN direction='in' THEN amount END),0) as incoming, COALESCE(SUM(CASE WHEN direction='out' THEN amount END),0) as outgoing")->first();

        return view('payments.index', ['payments' => $payments, 'accounts' => Account::where('is_cash', true)->orderBy('code')->get(), 'sum' => $sum]);
    }

    public function store(Request $request, Document $document)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'], 'amount' => ['required', 'numeric', 'gt:0'], 'account_id' => ['required', 'exists:accounts,id'],
            'method' => ['required', 'in:'.implode(',', array_keys(Payment::METHODS))], 'reference' => ['nullable', 'string', 'max:80'], 'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['amount' => 'jumlah', 'account_id' => 'akun kas / bank']);

        $payment = $this->svc->record($document, $data);

        return back()->with('success', 'Pembayaran '.$payment->number.' sebesar '.rupiah($payment->amount).' berhasil dicatat.');
    }

    public function void(Payment $payment)
    {
        $this->svc->void($payment);

        return back()->with('success', 'Pembayaran dibatalkan dan jurnal dibalik.');
    }
}
