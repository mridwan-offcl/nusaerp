<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\CrmActivity;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Leave;
use App\Services\BiService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private BiService $bi) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $monthStart = now()->startOfMonth()->toDateString();
        $lastStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
        $today = now()->toDateString();
        $d = ['kpi' => $this->bi->kpis($user), 'approvals' => $this->bi->pendingApprovals($user)];

        if ($user->can('finance.view')) {
            $d['pnl'] = $this->bi->pnl($monthStart, $today);
            $d['pnlLast'] = $this->bi->pnl($lastStart, $lastEnd);
            $d['series'] = $this->bi->monthlySeries(6);
            $d['cashflow'] = $this->bi->cashFlowSeries(6);
            $d['aging'] = $this->bi->agingBuckets('sales_invoice');
            $d['overdueAr'] = $this->bi->overdue('sales_invoice');
            $d['overdueAp'] = $this->bi->overdue('purchase_invoice');
        }
        if ($user->can('sales.view') || $user->can('analytics.view')) {
            $from = now()->subDays(89)->toDateString();
            $d['topProducts'] = $this->bi->salesByProduct($from, $today, 5);
            $d['byCategory'] = $this->bi->salesByCategory($from, $today);
            $d['recentInvoices'] = Document::with('customer')->where('type', 'sales_invoice')->latest('date')->latest('id')->limit(6)->get();
        }
        if ($user->can('inventory.view')) {
            $d['lowStock'] = $this->bi->lowStock()->take(6);
        }
        if ($user->can('crm.view')) {
            $d['pipeline'] = $this->bi->pipeline();
            $d['tasks'] = CrmActivity::with('lead')->whereNull('done_at')->orderBy('due_at')->limit(5)->get();
        }
        if ($user->can('hr.view')) {
            $d['hr'] = [
                'headcount' => Employee::where('is_active', true)->count(),
                'present' => Attendance::where('date', $today)->whereIn('status', ['present', 'late'])->count(),
                'away' => Attendance::where('date', $today)->whereIn('status', ['leave', 'sick', 'permit'])->count(),
                'pendingLeaves' => Leave::where('status', 'pending')->count(),
                'byDept' => $this->bi->headcountByDepartment(),
            ];
        }
        if ($user->can('purchasing.view')) {
            $d['openPo'] = Document::with('supplier')->where('type', 'purchase_order')->whereIn('status', ['approved', 'partial', 'pending'])->latest('date')->limit(5)->get();
        }
        if ($user->can('logs.view')) {
            $d['activity'] = ActivityLog::with('user')->latest('id')->limit(7)->get();
        }
        $d['refresh'] = (int) setting('realtime_refresh', 60);

        return view('dashboard', $d);
    }

    /** JSON KPI untuk pembaruan otomatis dasbor (polling). */
    public function summary(Request $request)
    {
        return response()->json(['kpi' => $this->bi->kpis($request->user()), 'time' => now()->format('H:i:s')]);
    }
}
