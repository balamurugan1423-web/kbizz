<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RestaurantController extends Controller
{
    /**
     * Set up permission middlewares in the constructor.
     */
    public function __construct()
    {
        $this->middleware('permission:restaurant.read')->only(['listTables', 'listOrders', 'showOrder']);
        $this->middleware('permission:restaurant.create')->only(['storeTable', 'placeOrder']);
        $this->middleware('permission:restaurant.update')->only(['updateStatus', 'billOrder']);
        $this->middleware('permission:restaurant.delete')->only(['destroyTable']);
    }

    /**
     * Display a listing of the dining tables.
     */
    public function listTables(Request $request): JsonResponse
    {
        $tables = RestaurantTable::latest()->get();

        return response()->json([
            'success' => true,
            'data'    => $tables,
        ]);
    }

    /**
     * Store a newly created dining table.
     */
    public function storeTable(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'table_no' => [
                'required',
                'string',
                'max:20',
                Rule::unique('restaurant_tables')->where('company_id', $companyId),
            ],
            'capacity' => 'required|integer|min:1',
        ]);

        $table = RestaurantTable::create([
            'company_id' => $companyId,
            'table_no'   => $request->table_no,
            'capacity'   => $request->capacity,
            'status'     => 'free',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Dining table added successfully.',
            'data'    => $table,
        ], 201);
    }

    /**
     * Delete a dining table.
     */
    public function destroyTable(int $id): JsonResponse
    {
        $table = RestaurantTable::findOrFail($id);

        if ($table->status === 'occupied') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete an occupied table.',
            ], 400);
        }

        $table->delete();

        return response()->json([
            'success' => true,
            'message' => 'Dining table deleted successfully.',
        ]);
    }

    /**
     * Display a listing of orders.
     */
    public function listOrders(Request $request): JsonResponse
    {
        $query = Order::with(['table', 'customer', 'items.product']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('table_id')) {
            $query->where('table_id', $request->input('table_id'));
        }

        $orders = $query->latest('date')->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'data'    => $orders,
        ]);
    }

    /**
     * Display the specified order.
     */
    public function showOrder(int $id): JsonResponse
    {
        $order = Order::with(['table', 'customer', 'items.product'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $order,
        ]);
    }

    /**
     * Place a new order.
     */
    public function placeOrder(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'table_id'           => [
                'nullable',
                Rule::exists('restaurant_tables', 'id')->where('company_id', $companyId),
            ],
            'customer_id'        => [
                'nullable',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'items'              => 'required|array|min:1',
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->where('company_id', $companyId),
            ],
            'items.*.quantity'   => 'required|numeric|min:0.001',
            'items.*.notes'      => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $table = null;
            if ($request->filled('table_id')) {
                $table = RestaurantTable::lockForUpdate()->findOrFail($request->table_id);
            }

            $orderNo = $this->generateOrderNumber($companyId);

            $total = 0;
            $itemsData = [];

            foreach ($request->input('items') as $item) {
                $product = Product::findOrFail($item['product_id']);
                $price = $product->sale_price;
                $qty = (float)$item['quantity'];

                $lineTotal = $qty * $price;
                $total += $lineTotal;

                $itemsData[] = [
                    'product_id' => $item['product_id'],
                    'quantity'   => $qty,
                    'price'      => $price,
                    'notes'      => $item['notes'] ?? null,
                ];
            }

            $order = Order::create([
                'company_id'  => $companyId,
                'table_id'    => $request->table_id,
                'customer_id' => $request->customer_id,
                'order_no'    => $orderNo,
                'date'        => now(),
                'total'       => $total,
                'status'      => 'pending',
            ]);

            foreach ($itemsData as $itemData) {
                $order->items()->create($itemData);
            }

            if ($table) {
                $table->update(['status' => 'occupied']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully.',
                'data'    => $order->load(['items.product', 'table']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to place order.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Update order status.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,preparing,served,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $oldStatus = $order->status;
        $newStatus = $request->status;

        if ($oldStatus === 'billed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot change status of a billed order.',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $order->update(['status' => $newStatus]);

            // If cancelled, reset table status if no other active orders exist on that table.
            if ($newStatus === 'cancelled' && $order->table_id) {
                $otherActiveOrders = Order::where('table_id', $order->table_id)
                    ->where('id', '!=', $order->id)
                    ->whereIn('status', ['pending', 'preparing', 'served'])
                    ->exists();

                if (!$otherActiveOrders) {
                    $table = RestaurantTable::find($order->table_id);
                    if ($table) {
                        $table->update(['status' => 'free']);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully.',
                'data'    => $order->load(['items.product', 'table']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Process billing and free the dining table.
     */
    public function billOrder(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        if ($order->status === 'billed') {
            return response()->json([
                'success' => false,
                'message' => 'Order is already billed.',
            ], 400);
        }

        if ($order->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot bill a cancelled order.',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $order->update(['status' => 'billed']);

            if ($order->table_id) {
                $otherActiveOrders = Order::where('table_id', $order->table_id)
                    ->where('id', '!=', $order->id)
                    ->whereIn('status', ['pending', 'preparing', 'served'])
                    ->exists();

                if (!$otherActiveOrders) {
                    $table = RestaurantTable::find($order->table_id);
                    if ($table) {
                        $table->update(['status' => 'free']);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order billed successfully.',
                'data'    => $order->load(['items.product', 'table']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process billing.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Generate dynamic sequential order numbers: ORD-YYYY-XXXX.
     */
    private function generateOrderNumber(int $companyId): string
    {
        $year = date('Y');
        $prefix = "ORD-{$year}-";

        $maxOrderNo = Order::where('company_id', $companyId)
            ->where('order_no', 'like', "{$prefix}%")
            ->max('order_no');

        if ($maxOrderNo) {
            $sequence = (int) substr($maxOrderNo, strlen($prefix));
            $nextSequence = $sequence + 1;
        } else {
            $nextSequence = 1;
        }

        return $prefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
