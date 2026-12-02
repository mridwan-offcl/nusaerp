<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Controller dasar untuk data master sederhana (kategori, satuan, supplier, pelanggan, gudang).
 * Tampilan & validasi digerakkan oleh definisi di cfg().
 */
abstract class MasterController extends Controller
{
    abstract protected function cfg(): array;

    protected function modelClass(): string
    {
        return $this->cfg()['model'];
    }

    public function index(Request $request)
    {
        $cfg = $this->cfg();
        $q = trim((string) $request->query('q'));

        $query = $this->modelClass()::query();
        if (! empty($cfg['withCount'])) {
            $query->withCount($cfg['withCount']);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($cfg, $q) {
                foreach ($cfg['search'] as $col) {
                    $w->orWhere($col, 'like', "%{$q}%");
                }
            });
        }
        $items = $query->orderBy($cfg['orderBy'] ?? 'name')->paginate($cfg['perPage'] ?? (int) setting('per_page', 15))->withQueryString();

        return view('masters.index', compact('cfg', 'items', 'q'));
    }

    public function store(Request $request)
    {
        $cfg = $this->cfg();
        $data = $this->validated($request);
        $this->fillCode($data, $cfg);
        $model = $this->modelClass()::create($data);
        $this->afterSave($model, $request);

        return back()->with('success', ucfirst($cfg['singular']).' berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $cfg = $this->cfg();
        $model = $this->modelClass()::findOrFail($id);
        $data = $this->validated($request, $model);
        $this->fillCode($data, $cfg, $model);
        $model->update($data);
        $this->afterSave($model, $request);

        return back()->with('success', ucfirst($cfg['singular']).' berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $cfg = $this->cfg();
        $model = $this->modelClass()::findOrFail($id);

        foreach ($cfg['guard'] ?? [] as $relation => $label) {
            if ($model->{$relation}()->exists()) {
                return back()->with('error', ucfirst($cfg['singular'])." tidak dapat dihapus karena masih dipakai oleh {$label}.");
            }
        }
        if ($msg = $this->cannotDelete($model)) {
            return back()->with('error', $msg);
        }

        $model->delete();

        return back()->with('success', ucfirst($cfg['singular']).' berhasil dihapus.');
    }

    protected function validated(Request $request, ?Model $model = null): array
    {
        $cfg = $this->cfg();
        $rules = [];
        foreach ($cfg['fields'] as $f) {
            $r = $f['rules'] ?? 'nullable|string|max:255';
            $r = is_array($r) ? $r : explode('|', $r);
            if (! empty($f['unique'])) {
                $r[] = Rule::unique($model?->getTable() ?? (new ($this->modelClass()))->getTable(), $f['name'])->ignore($model?->getKey());
            }
            $rules[$f['name']] = $r;
        }
        $data = $request->validate($rules);

        foreach ($cfg['fields'] as $f) {
            if (($f['type'] ?? '') === 'checkbox') {
                $data[$f['name']] = $request->boolean($f['name']);
            }
        }

        return $data;
    }

    private function fillCode(array &$data, array $cfg, ?Model $model = null): void
    {
        if (isset($cfg['codePrefix']) && empty($data['code'])) {
            $data['code'] = $model?->code ?: $this->nextCode($cfg['codePrefix']);
        }
    }

    private function nextCode(string $prefix): string
    {
        $last = $this->modelClass()::where('code', 'like', $prefix.'-%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix) + 1)) + 1 : 1;

        return $prefix.'-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }

    protected function afterSave(Model $model, Request $request): void {}

    protected function cannotDelete(Model $model): ?string
    {
        return null;
    }
}
