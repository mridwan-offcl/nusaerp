<?php

namespace App\Http\Controllers;

use App\Models\Leave;
use App\Services\HrService;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(private HrService $hr) {}

    public function index(Request $request)
    {
        $leaves = Leave::with(['employee.department', 'approver'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->q, fn ($q, $v) => $q->whereHas('employee', fn ($e) => $e->where('name', 'like', "%{$v}%")))
            ->orderByRaw("status = 'pending' DESC")->latest('from_date')->paginate(15)->withQueryString();

        return view('hr.leaves.index', ['leaves' => $leaves, 'pending' => Leave::where('status', 'pending')->count(), 'canReview' => auth()->user()->can('leaves.approve')]);
    }

    public function review(Request $request, Leave $leave)
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:250']]);
        $this->hr->reviewLeave($leave, $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('success', $data['decision'] === 'approve' ? 'Cuti disetujui dan absensi diperbarui otomatis.' : 'Pengajuan cuti ditolak.');
    }
}
