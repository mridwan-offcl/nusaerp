<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->query('date', today()->toDateString());
        $month = $request->query('month', substr($date, 0, 7));
        $view = $request->query('view', 'day');

        $employees = Employee::with('department')->where('is_active', true)->orderBy('code')->get();

        if ($view === 'month') {
            $start = $month.'-01';
            $end = \Illuminate\Support\Carbon::parse($start)->endOfMonth()->toDateString();
            $att = Attendance::whereBetween('date', [$start, $end])->get()->groupBy('employee_id');
            $recap = $employees->map(function ($e) use ($att) {
                $g = $att->get($e->id, collect());

                return ['employee' => $e, 'present' => $g->whereIn('status', ['present', 'late'])->count(), 'late' => $g->where('status', 'late')->count(), 'late_min' => $g->sum('late_minutes'),
                    'leave' => $g->where('status', 'leave')->count(), 'sick' => $g->where('status', 'sick')->count(), 'permit' => $g->where('status', 'permit')->count(),
                    'absent' => $g->where('status', 'absent')->count(), 'overtime' => $g->sum('overtime_minutes')];
            });

            return view('hr.attendance.index', ['view' => 'month', 'date' => $date, 'month' => $month, 'recap' => $recap, 'rows' => collect(), 'summary' => []]);
        }

        $records = Attendance::where('date', $date)->get()->keyBy('employee_id');
        $rows = $employees->map(fn ($e) => ['employee' => $e, 'att' => $records->get($e->id)]);
        $summary = [
            'present' => $records->whereIn('status', ['present', 'late'])->count(), 'late' => $records->where('status', 'late')->count(),
            'away' => $records->whereIn('status', ['leave', 'sick', 'permit'])->count(), 'absent' => $records->where('status', 'absent')->count(),
            'none' => $employees->count() - $records->count(),
        ];

        return view('hr.attendance.index', ['view' => 'day', 'date' => $date, 'month' => $month, 'rows' => $rows, 'recap' => collect(), 'summary' => $summary]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'], 'date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(array_keys(Attendance::STATUSES))], 'check_in' => ['nullable', 'date_format:H:i'], 'check_out' => ['nullable', 'date_format:H:i', 'after:check_in'],
            'notes' => ['nullable', 'string', 'max:200'],
        ], [], ['check_out' => 'jam pulang', 'check_in' => 'jam masuk']);

        $in = $data['check_in'] ?? null;
        $out = $data['check_out'] ?? null;
        $late = 0;
        $ot = 0;
        if ($in && in_array($data['status'], ['present', 'late'], true)) {
            $start = \Illuminate\Support\Carbon::parse($data['date'].' '.setting('work_start', '08:00'));
            $at = \Illuminate\Support\Carbon::parse($data['date'].' '.$in);
            if ($at->gt($start->copy()->addMinutes((int) setting('late_tolerance', 10)))) {
                $late = (int) abs($start->diffInMinutes($at));
                $data['status'] = 'late';
            }
        }
        if ($out) {
            $end = \Illuminate\Support\Carbon::parse($data['date'].' '.setting('work_end', '17:00'));
            $o = \Illuminate\Support\Carbon::parse($data['date'].' '.$out);
            $ot = $o->gt($end->copy()->addMinutes(30)) ? (int) abs($end->diffInMinutes($o)) : 0;
        }
        if (in_array($data['status'], ['absent', 'sick', 'permit', 'leave', 'off'], true)) {
            $in = $out = null;
        }
        Attendance::updateOrCreate(['employee_id' => $data['employee_id'], 'date' => $data['date']], [
            'status' => $data['status'], 'check_in' => $in ? $in.':00' : null, 'check_out' => $out ? $out.':00' : null,
            'late_minutes' => $late, 'overtime_minutes' => $ot, 'notes' => $data['notes'] ?? null,
        ]);
        activity('update', 'Mengubah absensi '.Employee::find($data['employee_id'])->name.' tanggal '.tgl($data['date']));

        return back()->with('success', 'Absensi disimpan.');
    }
}
