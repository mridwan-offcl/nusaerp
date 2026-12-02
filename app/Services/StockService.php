<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh perubahan stok wajib lewat service ini: transaksi DB + kunci baris (lockForUpdate),
 * biaya rata-rata bergerak (moving average), dan pencatatan mutasi.
 */
class StockService
{
    public function quantity(int $productId, int $warehouseId): float
    {
        return (float) Stock::where('product_id', $productId)->where('warehouse_id', $warehouseId)->value('quantity');
    }

    protected function lockedStock(int $productId, int $warehouseId): Stock
    {
        Stock::insertOrIgnore(['product_id' => $productId, 'warehouse_id' => $warehouseId, 'quantity' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return Stock::where('product_id', $productId)->where('warehouse_id', $warehouseId)->lockForUpdate()->firstOrFail();
    }

    /** Barang masuk. $recalcAvg=false untuk transfer (biaya rata-rata tidak berubah). */
    public function in(Product $product, int $warehouseId, float $qty, float $unitCost, array $ref = [], mixed $date = null, bool $recalcAvg = true): ?StockMovement
    {
        if (! $product->isGoods() || $qty <= 0) {
            return null;
        }

        return DB::transaction(function () use ($product, $warehouseId, $qty, $unitCost, $ref, $date, $recalcAvg) {
            $p = Product::whereKey($product->id)->lockForUpdate()->first();
            $stock = $this->lockedStock($p->id, $warehouseId);

            if ($recalcAvg) {
                $total = max(0, (float) Stock::where('product_id', $p->id)->sum('quantity'));
                $avg = ($total + $qty) > 0 ? (($total * (float) $p->avg_cost) + ($qty * $unitCost)) / ($total + $qty) : $unitCost;
                $p->avg_cost = round($avg, 4);
                if (($ref['type'] ?? '') === 'goods_receipt') {
                    $p->buy_price = round($unitCost, 2);
                }
                $p->saveQuietly();
            }

            $stock->quantity = round((float) $stock->quantity + $qty, 2);
            $stock->save();

            return $this->record($p, $warehouseId, 'in', $qty, (float) $stock->quantity, $unitCost, $ref, $date);
        });
    }

    /** Barang keluar. Mengembalikan mutasi (unit_cost = biaya rata-rata saat keluar). */
    public function out(Product $product, int $warehouseId, float $qty, array $ref = [], mixed $date = null): ?StockMovement
    {
        if (! $product->isGoods() || $qty <= 0) {
            return null;
        }

        return DB::transaction(function () use ($product, $warehouseId, $qty, $ref, $date) {
            $p = Product::whereKey($product->id)->lockForUpdate()->first();
            $stock = $this->lockedStock($p->id, $warehouseId);

            if (! (bool) setting('allow_negative_stock', 0) && (float) $stock->quantity < $qty) {
                throw new BusinessException("Stok {$p->name} tidak cukup di gudang ini (tersedia ".qty($stock->quantity).', diminta '.qty($qty).').');
            }

            $stock->quantity = round((float) $stock->quantity - $qty, 2);
            $stock->save();

            return $this->record($p, $warehouseId, 'out', -$qty, (float) $stock->quantity, (float) $p->avg_cost, $ref, $date);
        });
    }

    /** Penyesuaian (opname): $delta positif = tambah, negatif = kurang. */
    public function adjust(Product $product, int $warehouseId, float $delta, array $ref = [], mixed $date = null): ?StockMovement
    {
        if (! $product->isGoods() || abs($delta) < 0.001) {
            return null;
        }

        if ($delta > 0) {
            $mv = $this->in($product, $warehouseId, $delta, (float) $product->fresh()->avg_cost, $ref, $date, false);
        } else {
            $mv = $this->out($product, $warehouseId, abs($delta), $ref, $date);
        }
        $mv?->update(['type' => 'adjust']);

        return $mv;
    }

    protected function record(Product $p, int $warehouseId, string $type, float $signedQty, float $balance, float $unitCost, array $ref, mixed $date): StockMovement
    {
        return StockMovement::create([
            'product_id' => $p->id, 'warehouse_id' => $warehouseId, 'type' => $type,
            'quantity' => $signedQty, 'balance' => $balance, 'unit_cost' => $unitCost,
            'ref_type' => $ref['type'] ?? null, 'ref_id' => $ref['id'] ?? null, 'ref_number' => $ref['number'] ?? null,
            'notes' => $ref['notes'] ?? null,
            'moved_on' => Carbon::parse($date ?? today())->toDateString(),
            'user_id' => auth()->id(),
        ]);
    }
}
