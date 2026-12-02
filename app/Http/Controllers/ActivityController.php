<?php

namespace App\Http\Controllers;

use App\Models\CrmActivity;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'open');
        $activities = CrmActivity::with(['lead', 'customer', 'user'])
            ->when($filter === 'open', fn ($q) => $q->whereNull('done_at'))
            ->when($filter === 'overdue', fn ($q) => $q->whereNull('done_at')->where('due_at', '<', now()))
            ->when($filter === 'done', fn ($q) => $q->whereNotNull('done_at'))
            ->when($request->mine, fn ($q) => $q->where('user_id', auth()->id()))
            ->orderByRaw('done_at IS NOT NULL')->orderBy('due_at')->paginate(20)->withQueryString();

        return view('crm.activities', [
            'activities' => $activities, 'filter' => $filter, 'leads' => Lead::whereNotIn('stage', ['won', 'lost'])->orderBy('name')->get(['id', 'name', 'company']),
            'counts' => ['open' => CrmActivity::whereNull('done_at')->count(), 'overdue' => CrmActivity::whereNull('done_at')->where('due_at', '<', now())->count(), 'done' => CrmActivity::whereNotNull('done_at')->count()],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lead_id' => ['nullable', 'exists:leads,id'], 'customer_id' => ['nullable', 'exists:customers,id'], 'type' => ['required', Rule::in(array_keys(CrmActivity::TYPES))],
            'subject' => ['required', 'string', 'max:200'], 'notes' => ['nullable', 'string', 'max:2000'], 'due_at' => ['nullable', 'date'], 'done' => ['nullable', 'boolean'],
        ], [], ['subject' => 'judul aktivitas']);
        $data['user_id'] = auth()->id();
        $data['done_at'] = $request->boolean('done') ? now() : null;
        unset($data['done']);
        CrmActivity::create($data);

        return back()->with('success', 'Aktivitas berhasil dicatat.');
    }

    public function toggle(CrmActivity $activity)
    {
        $activity->update(['done_at' => $activity->done_at ? null : now()]);

        return back()->with('success', $activity->done_at ? 'Aktivitas ditandai selesai.' : 'Aktivitas dibuka kembali.');
    }

    public function destroy(CrmActivity $activity)
    {
        $activity->delete();

        return back()->with('success', 'Aktivitas dihapus.');
    }
}
