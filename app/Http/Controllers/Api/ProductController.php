<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Set up permission middlewares in the constructor.
     */
    public function __construct()
    {
        $this->middleware('permission:products.read')->only(['index', 'show']);
        $this->middleware('permission:products.create')->only(['store']);
        $this->middleware('permission:products.update')->only(['update', 'adjustStock', 'toggleActive']);
        $this->middleware('permission:products.delete')->only(['destroy']);
    }

    /**
     * Display a listing of the company's products.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query();

        // Search filter (name or barcode)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        // Return paginated list
        $products = $query->latest()->paginate($request->integer('per_page', 10));

        // Get distinct categories for filtering on front-end
        $categories = Product::where('company_id', $request->user()->company_id)
                             ->whereNotNull('category')
                             ->where('category', '!=', '')
                             ->distinct()
                             ->pluck('category');

        return response()->json([
            'success'    => true,
            'data'       => $products,
            'categories' => $categories,
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'name'           => 'required|string|max:100',
            'category'       => 'nullable|string|max:100',
            'unit'           => 'required|string|max:20',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price'     => 'required|numeric|min:0',
            'gst_rate'       => 'required|numeric|in:0,5,12,18,28',
            'min_stock'      => 'required|numeric|min:0',
            'barcode'        => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products')->where('company_id', $companyId),
            ],
            'initial_stock'  => 'nullable|numeric|min:0',
        ]);

        $initialStock = $request->input('initial_stock', 0);

        DB::beginTransaction();
        try {
            $product = Product::create([
                'company_id'     => $companyId,
                'name'           => $request->name,
                'category'       => $request->category,
                'unit'           => $request->unit,
                'purchase_price' => $request->purchase_price,
                'sale_price'     => $request->sale_price,
                'gst_rate'       => $request->gst_rate,
                'stock_quantity' => $initialStock,
                'min_stock'      => $request->min_stock,
                'barcode'        => $request->barcode,
            ]);

            // If initial stock is entered, log a stock movement
            if ($initialStock > 0) {
                StockMovement::create([
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                    'type'       => 'in',
                    'quantity'   => $initialStock,
                    'reference'  => 'Opening Stock',
                    'date'       => now()->toDateString(),
                    'notes'      => 'Initial inventory registration.',
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Product created successfully.',
                'data'    => $product,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to register product. Please try again.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display the specified product with recent movements.
     */
    public function show(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        
        // Load recent stock movements
        $movements = $product->stockMovements()
                             ->latest()
                             ->limit(10)
                             ->get();

        return response()->json([
            'success'   => true,
            'data'      => $product,
            'movements' => $movements,
        ]);
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $companyId = $request->user()->company_id;

        $request->validate([
            'name'           => 'required|string|max:100',
            'category'       => 'nullable|string|max:100',
            'unit'           => 'required|string|max:20',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price'     => 'required|numeric|min:0',
            'gst_rate'       => 'required|numeric|in:0,5,12,18,28',
            'min_stock'      => 'required|numeric|min:0',
            'barcode'        => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products')->where('company_id', $companyId)->ignore($product->id),
            ],
        ]);

        // Note: stock_quantity is NOT directly updated here to preserve audit trails.
        $product->update($request->only([
            'name', 'category', 'unit', 'purchase_price', 'sale_price', 'gst_rate', 'min_stock', 'barcode'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Product catalog details updated successfully.',
            'data'    => $product,
        ]);
    }

    /**
     * Remove the specified product.
     */
    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->delete(); // Cascades delete to stock_movements in DB

        return response()->json([
            'success' => true,
            'message' => 'Product removed from catalog.',
        ]);
    }

    /**
     * Perform a manual stock adjustment and log a movement.
     */
    public function adjustStock(Request $request, int $id): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'type'      => 'required|in:in,out,adjustment',
            'quantity'  => 'required|numeric|min:0.001',
            'date'      => 'required|date',
            'reference' => 'nullable|string|max:100',
            'notes'     => 'nullable|string',
        ]);

        $type = $request->input('type');
        $quantity = $request->input('quantity');

        DB::beginTransaction();
        try {
            // Lock product row for safe concurrent modification
            $product = Product::where('id', $id)
                              ->lockForUpdate()
                              ->firstOrFail();

            $oldStock = $product->stock_quantity;
            $moveQty = $quantity;

            if ($type === 'in') {
                $newStock = $oldStock + $quantity;
            } elseif ($type === 'out') {
                $newStock = $oldStock - $quantity;
            } else { // 'adjustment' (explicit overwrite)
                $newStock = $quantity;
                $moveQty = $quantity - $oldStock; // log the relative adjustment delta
            }

            // Update stock quantity on the product
            $product->update(['stock_quantity' => $newStock]);

            // Create auditing stock movement record
            $movement = StockMovement::create([
                'company_id' => $companyId,
                'product_id' => $product->id,
                'type'       => $type,
                'quantity'   => $moveQty,
                'reference'  => $request->input('reference', 'Manual Adjustment'),
                'date'       => $request->input('date'),
                'notes'      => $request->input('notes'),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventory adjusted successfully.',
                'data'    => $product,
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to adjust stock. Please try again.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Toggle the active status of a product.
     */
    public function toggleActive(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->is_active = !$product->is_active;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Product active status updated successfully.',
            'data'    => $product
        ]);
    }
}
