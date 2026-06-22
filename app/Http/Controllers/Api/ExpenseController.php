<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    /**
     * Constructor setting up RBAC policies.
     */
    public function __construct()
    {
        $this->middleware('permission:expenses.read')->only(['index', 'show']);
        $this->middleware('permission:expenses.create')->only(['store']);
        $this->middleware('permission:expenses.update')->only(['update']);
        $this->middleware('permission:expenses.delete')->only(['destroy']);
    }

    /**
     * Display a listing of the company's expenses.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Expense::query();

        // Search by category or description
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('category', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('date', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->where('date', '<=', $request->input('end_date'));
        }

        // Paginate results
        $expenses = $query->latest('date')->latest('id')->paginate($request->integer('per_page', 10));

        // Format receipt photo URLs
        $expenses->getCollection()->transform(function ($expense) {
            $data = $expense->toArray();
            $data['receipt_photo_url'] = $expense->receipt_photo ? asset('storage/' . $expense->receipt_photo) : null;
            return $data;
        });

        return response()->json([
            'success' => true,
            'data'    => $expenses,
        ]);
    }

    /**
     * Store a newly created expense.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'category'      => 'required|string|max:100',
            'amount'        => 'required|numeric|min:0.01',
            'date'          => 'required|date',
            'description'   => 'nullable|string',
            'receipt_photo' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048', // 2MB max
        ]);

        $photoPath = null;
        if ($request->hasFile('receipt_photo')) {
            $photoPath = $request->file('receipt_photo')->store('receipts', 'public');
        }

        $expense = Expense::create([
            'company_id'    => $companyId,
            'category'      => $request->category,
            'amount'        => $request->amount,
            'date'          => $request->date,
            'description'   => $request->description,
            'receipt_photo' => $photoPath,
        ]);

        $data = $expense->toArray();
        $data['receipt_photo_url'] = $photoPath ? asset('storage/' . $photoPath) : null;

        return response()->json([
            'success' => true,
            'message' => 'Expense recorded successfully.',
            'data'    => $data,
        ], 201);
    }

    /**
     * Display the specified expense.
     */
    public function show(int $id): JsonResponse
    {
        $expense = Expense::findOrFail($id);

        $data = $expense->toArray();
        $data['receipt_photo_url'] = $expense->receipt_photo ? asset('storage/' . $expense->receipt_photo) : null;

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * Update the specified expense.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $expense = Expense::findOrFail($id);

        $request->validate([
            'category'      => 'required|string|max:100',
            'amount'        => 'required|numeric|min:0.01',
            'date'          => 'required|date',
            'description'   => 'nullable|string',
            'receipt_photo' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $photoPath = $expense->receipt_photo;
        if ($request->hasFile('receipt_photo')) {
            // Delete old photo if it exists
            if ($expense->receipt_photo) {
                Storage::disk('public')->delete($expense->receipt_photo);
            }
            $photoPath = $request->file('receipt_photo')->store('receipts', 'public');
        }

        $expense->update([
            'category'      => $request->category,
            'amount'        => $request->amount,
            'date'          => $request->date,
            'description'   => $request->description,
            'receipt_photo' => $photoPath,
        ]);

        $data = $expense->toArray();
        $data['receipt_photo_url'] = $photoPath ? asset('storage/' . $photoPath) : null;

        return response()->json([
            'success' => true,
            'message' => 'Expense record updated successfully.',
            'data'    => $data,
        ]);
    }

    /**
     * Remove the specified expense from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $expense = Expense::findOrFail($id);

        // Delete photo if exists
        if ($expense->receipt_photo) {
            Storage::disk('public')->delete($expense->receipt_photo);
        }

        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'Expense voided and deleted successfully.',
        ]);
    }
}
