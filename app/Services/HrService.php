<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class HrService
{
    public function clockIn(Employee $e, ?Carbon $at = null): Attendance
    {
        $at ??= now();

        return DB::transaction(function () use ($e, $at) {
            $a = Attendance::where('employee_id', $e->id)->whereDate('date', $at->toDateString())->lockForUpdate()->first();
            if ($a && $a->check_in) {
                throw new BusinessException('Anda sudah absen masuk hari ini pukul '.substr($a->check_in, 0, 5).'.');
            }
            $start = Carbon::parse($at->toDateString().' '.setting('work_start', '08:00'));
            $late = $at->gt($start->copy()->addMinutes((int) setting('late_tolerance', 10))) ? (int) abs($start->diffInMinutes($at)) : 0;

            return Attendance::updateOrCreate(
                ['employee_id' => $e->id, 'date' => $at->toDateString()],
                ['check_in' => $at->format('H:i:s'), 'status' => $late > 0 ? 'late' : 'present', 'late_minutes' => $late],
            );
        });
    }

    public function clockOut(Employee $e, ?Carbon $at = null): Attendance
    {
        $at ??= now();

        return DB::transaction(function () use ($e, $at) {
            $a = Attendance::where('employee_id', $e->id)->whereDate('date', $at->toDateString())->lockForUpdate()->first();
            if (! $a || ! $a->check_in) {
                throw new BusinessException('Anda belum absen masuk hari ini.');
            }
            if ($a->check_out) {
                throw new BusinessException('Anda sudah absen pulang hari ini.');
            }
            $end = Carbon::parse($at->toDateString().' '.setting('work_end', '17:00'));
            $ot = $at->gt($end->copy()->addMinutes(30)) ? (int) abs($end->diffInMinutes($at)) : 0;
            $a->update(['check_out' => $at->format('H:i:s'), 'overtime_minutes' => $ot]);

            return $a;
        });
    }

    public function requestLeave(Employee $e, array $data): Leave
    {
        $from = Carbon::parse($data['from_date']);
        $to = Carbon::parse($data['to_date']);
        if ($to->lt($from)) {
            throw new BusinessException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }
        $days = $this->workingDays($from, $to);
        if ($days < 1) {
            throw new BusinessException('Rentang tanggal tidak mengandung hari kerja.');
        }
        if (($data['type'] ?? 'annual') === 'annual' && $days > $e->leaveBalance((int) $from->format('Y'))) {
            throw new BusinessException('Sisa cuti tahunan tidak mencukupi (sisa '.$e->leaveBalance((int) $from->format('Y')).' hari, diajukan '.$days.' hari).');
        }
        if (Leave::where('employee_id', $e->id)->whereIn('status', ['pending', 'approved'])->where('from_date', '<=', $to)->where('to_date', '>=', $from)->exists()) {
            throw new BusinessException('Sudah ada pengajuan cuti pada rentang tanggal tersebut.');
        }

        $leave = Leave::create([
            'employee_id' => $e->id, 'type' => $data['type'] ?? 'annual', 'from_date' => $from->toDateString(), 'to_date' => $to->toDateString(),
            'days' => $days, 'reason' => $data['reason'] ?? null, 'status' => 'pending',
        ]);
        AppNotification::toPermission('leaves.approve', 'Pengajuan cuti baru', "{$e->name} — {$days} hari ({$leave->typeLabel()})", route('hr.leaves.index'), 'warning');
        activity('create', "Mengajukan cuti {$days} hari untuk {$e->name}", null);

        return $leave;
    }

    public function reviewLeave(Leave $leave, bool $approve, ?string $note = null): Leave
    {
        return DB::transaction(function () use ($leave, $approve, $note) {
            $leave = Leave::whereKey($leave->id)->lockForUpdate()->firstOrFail();
            if ($leave->status !== 'pending') {
                throw new BusinessException('Pengajuan ini sudah diproses.');
            }
            $e = $leave->employee;
            if ($approve && $leave->type === 'annual' && $leave->days > $e->leaveBalance((int) $leave->from_date->format('Y'))) {
                throw new BusinessException('Sisa cuti karyawan tidak mencukupi.');
            }
            $leave->update(['status' => $approve ? 'approved' : 'rejected', 'approved_by' => auth()->id(), 'review_note' => $note]);

            if ($approve) {
                $status = ['sick' => 'sick', 'permit' => 'permit'][$leave->type] ?? 'leave';
                for ($d = $leave->from_date->copy(); $d->lte($leave->to_date); $d->addDay()) {
                    if ($d->isWeekend()) {
                        continue;
                    }
                    Attendance::updateOrCreate(['employee_id' => $e->id, 'date' => $d->toDateString()], ['status' => $status, 'check_in' => null, 'check_out' => null, 'late_minutes' => 0, 'notes' => 'Otomatis dari pengajuan cuti']);
                }
            }
            if ($e->user) {
                AppNotification::toUser($e->user->id, 'Pengajuan cuti '.($approve ? 'disetujui' : 'ditolak'), "{$leave->days} hari ({$leave->typeLabel()})", route('self.index'), $approve ? 'success' : 'danger');
            }
            activity($approve ? 'approve' : 'reject', ($approve ? 'Menyetujui' : 'Menolak')." cuti {$e->name}", null);

            return $leave;
        });
    }

    public function workingDays(Carbon $from, Carbon $to): int
    {
        $n = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if (! $d->isWeekend()) {
                $n++;
            }
        }

        return $n;
    }
}
