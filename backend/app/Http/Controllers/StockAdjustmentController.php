<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockAdjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    public function index(string $id): JsonResponse
    {
        $item = Item::find($id);

        if (! $item) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $adjustments = $item->adjustments()->with('user:id,name')->get();

        return response()->json([
            'message' => 'Stock adjustments retrieved successfully',
            'data' => $adjustments,
        ], 200);
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $delta = (int) $validated['delta'];
        $reason = isset($validated['reason']) ? trim($validated['reason']) : null;

        $adjustment = DB::transaction(function () use ($id, $delta, $reason, $request) {
            $item = Item::whereKey($id)->lockForUpdate()->first();

            if (! $item) {
                return null;
            }

            $stockBefore = (int) $item->stock;
            $stockAfter = $stockBefore + $delta;

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'delta' => ['Stok akhir tidak boleh bernilai negatif.'],
                ]);
            }

            if ($delta < 0 && abs($delta) > ($stockBefore * 0.5)) {
                if (! $reason || mb_strlen($reason) < 10) {
                    throw ValidationException::withMessages([
                        'reason' => ['Pengurangan lebih dari 50% stok wajib menyertakan alasan minimal 10 karakter.'],
                    ]);
                }
            }

            $item->stock = $stockAfter;
            $item->save();

            $record = StockAdjustment::create([
                'item_id' => $item->id,
                'user_id' => $request->user()->id,
                'delta' => $delta,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reason' => $reason !== '' ? $reason : null,
            ]);

            Log::info('stock_adjusted', [
                'actor_user_id' => $request->user()->id,
                'action' => 'adjust_item_stock',
                'reason' => 'atomic_stock_adjustment_committed',
                'item_id' => $item->id,
                'delta' => $delta,
                'stock_after' => $stockAfter,
            ]);

            return $record;
        });

        if (! $adjustment) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        return response()->json([
            'message' => 'Stock adjustment recorded successfully',
            'data' => $adjustment,
        ], 201);
    }
}
