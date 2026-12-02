<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $leads = Lead::with(['owner', 'customer'])->withCount(['activities as open_activities' => fn ($a) => $a->whereNull('done_at')])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('company', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($request->owner_id, fn ($w, $v) => $w->where('owner_id', $v))
            ->when($request->source, fn ($w, $v) => $w->where('source', $v))
            ->orderByDesc('value')->get()->toBase()->groupBy('stage');

        $stages = collect(Lead::STAGES)->map(function ($meta, $key) use ($leads) {
            $items = $leads->get($key, collect());

            return ['key' => $key, 'label' => $meta[0], 'color' => $meta[1], 'items' => $items, 'value' => $items->sum('value'), 'weighted' => $items->sum(fn ($l) => $l->value * $l->probability / 100)];
        });
        $open = $leads->except(['won', 'lost'])->flatten();
        $won = $leads->get('won', collect());
        $lost = $leads->get('lost', collect());

        return view('crm.leads', [
            'stages' => $stages, 'q' => $q, 'owners' => User::where('is_active', true)->whereIn('role', ['sales', 'manager', 'admin'])->orderBy('name')->get(),
            'summary' => [
                'open' => $open->count(), 'pipeline' => $open->sum('value'), 'weighted' => $open->sum(fn ($l) => $l->value * $l->probability / 100),
                'win_rate' => ($won->count() + $lost->count()) > 0 ? round($won->count() / ($won->count() + $lost->count()) * 100) : 0, 'won_value' => $won->sum('value'),
            ],
        ]);
    }

    public function show(Lead $lead)
    {
        $lead->load(['owner', 'customer', 'activities.user']);

        return view('crm.show', ['lead' => $lead, 'owners' => User::where('is_active', true)->whereIn('role', ['sales', 'manager', 'admin'])->orderBy('name')->get()]);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'], 'company' => ['nullable', 'string', 'max:150'], 'email' => ['nullable', 'email', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'],
            'source' => ['required', Rule::in(array_keys(Lead::SOURCES))], 'stage' => ['required', Rule::in(array_keys(Lead::STAGES))],
            'value' => ['required', 'numeric', 'min:0'], 'probability' => ['nullable', 'integer', 'between:0,100'], 'expected_close' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'exists:users,id'], 'lost_reason' => ['nullable', 'string', 'max:200'], 'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), [], ['name' => 'nama kontak', 'value' => 'nilai peluang']);
        $data['probability'] = $data['probability'] ?? Lead::STAGES[$data['stage']][2];
        $data['owner_id'] = $data['owner_id'] ?? auth()->id();
        $lead = Lead::create($data);

        return redirect()->route('leads.show', $lead)->with('success', 'Lead berhasil ditambahkan.');
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate($this->rules(), [], ['name' => 'nama kontak', 'value' => 'nilai peluang']);
        $data['probability'] = $data['probability'] ?? Lead::STAGES[$data['stage']][2];
        $lead->update($data);

        return back()->with('success', 'Lead berhasil diperbarui.');
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();

        return redirect()->route('leads.index')->with('success', 'Lead dihapus.');
    }

    public function stage(Request $request, Lead $lead)
    {
        $data = $request->validate(['stage' => ['required', Rule::in(array_keys(Lead::STAGES))], 'lost_reason' => ['nullable', 'string', 'max:200']]);
        if ($data['stage'] === 'lost' && empty($data['lost_reason'])) {
            $data['lost_reason'] = 'Tidak disebutkan';
        }
        $lead->update(['stage' => $data['stage'], 'probability' => Lead::STAGES[$data['stage']][2], 'lost_reason' => $data['stage'] === 'lost' ? $data['lost_reason'] : null]);

        return $request->expectsJson() ? response()->json(['ok' => true, 'stage' => $lead->stage]) : back()->with('success', 'Tahap lead dipindahkan ke '.$lead->stageLabel().'.');
    }

    public function convert(Lead $lead)
    {
        if ($lead->customer_id) {
            return back()->with('error', 'Lead ini sudah dikonversi menjadi pelanggan.');
        }
        $customer = Customer::create([
            'code' => Customer::nextCode(), 'name' => $lead->company ?: $lead->name, 'type' => $lead->company ? 'company' : 'person', 'contact_person' => $lead->name,
            'email' => $lead->email, 'phone' => $lead->phone, 'term_days' => 30, 'credit_limit' => 0, 'sales_user_id' => $lead->owner_id, 'is_active' => true,
            'notes' => 'Dikonversi dari lead pada '.tgl(today()),
        ]);
        $lead->update(['customer_id' => $customer->id, 'stage' => 'won', 'probability' => 100]);
        activity('create', "Mengonversi lead {$lead->name} menjadi pelanggan {$customer->code}", $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Lead berhasil dikonversi menjadi pelanggan.');
    }
}
