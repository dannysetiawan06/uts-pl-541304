<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        try {
            $items = Item::latest()->get();

            return response()->json([
                'message' => 'Items retrieved successfully',
                'data' => $items,
            ], 200);
        } catch (Throwable $e) {
            Log::error('item_list_failed', [
                'actor_user_id' => $request->user()?->id ?? 'guest',
                'action' => 'list_items',
                'reason' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Database unavailable'], 503);
        }
    }

    public function store(StoreItemRequest $request)
    {
        try {
            $data = $request->validated();
            $data['user_id'] = $request->user()->id;

            $item = Item::create($data);

            Log::info('item_created', [
                'actor_user_id' => $request->user()->id,
                'action' => 'create_item',
                'reason' => 'valid_payload_persisted',
                'item_id' => $item->id,
                'stock' => $item->stock,
            ]);

            return response()->json([
                'message' => 'Item created successfully',
                'data' => $item,
            ], 201);
        } catch (Throwable $e) {
            Log::error('item_create_failed', [
                'actor_user_id' => $request->user()?->id ?? 'guest',
                'action' => 'create_item',
                'reason' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to create item'], 503);
        }
    }

    public function show(string $id)
    {
        $item = Item::find($id);

        if (! $item) {
            Log::warning('item_not_found', [
                'actor_user_id' => request()->user()?->id ?? 'guest',
                'action' => 'show_item',
                'reason' => 'resource_id_does_not_exist',
                'item_id' => $id,
            ]);

            return response()->json([
                'message' => 'Item not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Item retrieved successfully',
            'data' => $item,
        ], 200);
    }

    public function update(UpdateItemRequest $request, string $id)
    {
        $item = Item::find($id);

        if (! $item) {
            Log::warning('item_update_not_found', [
                'actor_user_id' => $request->user()?->id ?? 'guest',
                'action' => 'update_item',
                'reason' => 'resource_id_does_not_exist',
                'item_id' => $id,
            ]);

            return response()->json([
                'message' => 'Item not found',
            ], 404);
        }

        $item->update($request->validated());

        Log::info('item_updated', [
            'actor_user_id' => $request->user()?->id ?? 'guest',
            'action' => 'update_item',
            'reason' => 'valid_update_persisted',
            'item_id' => $item->id,
        ]);

        return response()->json([
            'message' => 'Item updated successfully',
            'data' => $item,
        ], 200);
    }

    public function destroy(string $id)
    {
        $item = Item::find($id);

        if (! $item) {
            Log::warning('item_delete_not_found', [
                'actor_user_id' => request()->user()?->id ?? 'guest',
                'action' => 'delete_item',
                'reason' => 'resource_id_does_not_exist',
                'item_id' => $id,
            ]);

            return response()->json([
                'message' => 'Item not found',
            ], 404);
        }

        $item->delete();

        Log::info('item_deleted', [
            'actor_user_id' => request()->user()?->id ?? 'guest',
            'action' => 'delete_item',
            'reason' => 'resource_removed_by_user',
            'item_id' => $id,
        ]);

        return response()->json([
            'message' => 'Item deleted successfully',
        ], 200);
    }
}
