<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payslip;
use App\Services\HrService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** Portal karyawan: absen, cuti, dan slip gaji milik sendiri. */
class SelfServiceController extends Controller
{
    public function __construct(private HrService $hr) {}

    private function employee(Request $request)
    {
        $e = $request->user()->employee;
        abort_unless($e, 403, 'Akun Anda belum dihubungkan dengan data karyawan.');

        return $e;
    }

    public function index(Request $request)
    {
        $e = $this->employee($request)->load(['department', 'position']);
        $month = now()->format('Y-m');
        $att = Attendance::where('employee_id', $e->id)->where('date', 'like', $month.'%')->orderByDesc('date')->get();

        return view('self.index', [
            'e' => $e, 'today' => Attendance::where('employee_id', $e->id)->where('date', today())->first(), 'attendances' => $att,
            'summary' => ['present' => $att->whereIn('status', ['present', 'late'])->count(), 'late' => $att->where('status', 'late')->count(), 'absent' => $att->where('status', 'absent')->count(), 'overtime' => $att->sum('overtime_minutes')],
            'leaves' => Leave::where('employee_id', $e->id)->latest('from_date')->limit(10)->get(),
            'payslips' => Payslip::with('run')->where('employee_id', $e->id)->whereHas('run', fn ($q) => $q->whereIn('status', ['approved', 'paid']))->get()->sortByDesc(fn ($p) => $p->run->period)->take(6),
            'balance' => $e->leaveBalance(),
        ]);
    }

    public function clockIn(Request $request)
    {
        $a = $this->hr->clockIn($this->employee($request));

        return back()->with('success', 'Absen masuk tercatat pukul '.substr($a->check_in, 0, 5).($a->late_minutes ? " (terlambat {$a->late_minutes} menit)" : '').'.');
    }

    public function clockOut(Request $request)
    {
        $a = $this->hr->clockOut($this->employee($request));

        return back()->with('success', 'Absen pulang tercatat pukul '.substr($a->check_out, 0, 5).'. Terima kasih!');
    }

    public function requestLeave(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(Leave::TYPES))], 'from_date' => ['required', 'date', 'after_or_equal:today'], 'to_date' => ['required', 'date', 'after_or_equal:from_date'], 'reason' => ['required', 'string', 'max:250'],
        ], [], ['from_date' => 'tanggal mulai', 'to_date' => 'tanggal selesai', 'reason' => 'alasan']);
        $this->hr->requestLeave($this->employee($request), $data);

        return back()->with('success', 'Pengajuan cuti terkirim dan menunggu persetujuan.');
    }

    public function cancelLeave(Request $request, Leave $leave)
    {
        abort_unless($leave->employee_id === $this->employee($request)->id, 403);
        abort_unless($leave->status === 'pending', 422);
        $leave->update(['status' => 'cancelled']);

        return back()->with('success', 'Pengajuan cuti dibatalkan.');
    }

    private function ownSlip(Request $request, Payslip $payslip): Payslip
    {
        abort_unless($payslip->employee_id === $this->employee($request)->id && in_array($payslip->run->status, ['approved', 'paid'], true), 403);

        return $payslip->load(['employee.department', 'employee.position', 'run']);
    }

    public function payslip(Request $request, Payslip $payslip)
    {
        return view('hr.payroll.slip', ['slip' => $this->ownSlip($request, $payslip), 'pdf' => false]);
    }

    public function payslipPdf(Request $request, Payslip $payslip)
    {
        $slip = $this->ownSlip($request, $payslip);

        return Pdf::loadView('hr.payroll.slip', ['slip' => $slip, 'pdf' => true])->setPaper('a5', 'landscape')->download('slip-gaji-'.$slip->run->period.'.pdf');
    }
}
