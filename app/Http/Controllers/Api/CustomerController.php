<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Set up middleware inside the constructor.
     */
    public function __construct()
    {
        $this->middleware('permission:customers.read')->only(['index', 'show']);
        $this->middleware('permission:customers.create')->only(['store']);
        $this->middleware('permission:customers.update')->only(['update', 'toggleActive']);
        $this->middleware('permission:customers.delete')->only(['destroy']);
    }

    /**
     * Display a listing of the company's customers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Customer::query();

        // Implement search filters
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('aadhaar', 'like', "%{$search}%");
            });
        }

        // Paginate results (default 10)
        $customers = $query->latest()->paginate($request->integer('per_page', 10));

        // Format photo URLs
        $customers->getCollection()->transform(function ($customer) {
            $data = $customer->toArray();
            $data['photo_url'] = $customer->photo ? asset('storage/' . $customer->photo) : null;
            return $data;
        });

        return response()->json([
            'success' => true,
            'data'    => $customers,
        ]);
    }

    /**
     * Store a newly created customer.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'name'    => 'required|string|max:100',
            'phone'   => [
                'required',
                'string',
                'max:15',
                Rule::unique('customers')->where('company_id', $companyId),
            ],
            'email'   => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'aadhaar' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers')->where('company_id', $companyId),
            ],
            'photo'   => 'nullable|image|max:2048', // 2MB max
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('customers', 'public');
        }

        $customer = Customer::create([
            'company_id' => $companyId,
            'name'       => $request->name,
            'phone'      => $request->phone,
            'email'      => $request->email,
            'address'    => $request->address,
            'aadhaar'    => $request->aadhaar,
            'photo'      => $photoPath,
        ]);

        $data = $customer->toArray();
        $data['photo_url'] = $photoPath ? asset('storage/' . $photoPath) : null;

        return response()->json([
            'success' => true,
            'message' => 'Customer registered successfully.',
            'data'    => $data,
        ], 201);
    }

    /**
     * Display the specified customer.
     */
    public function show(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        
        $data = $customer->toArray();
        $data['photo_url'] = $customer->photo ? asset('storage/' . $customer->photo) : null;

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * Update the specified customer in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $companyId = $request->user()->company_id;

        $request->validate([
            'name'    => 'required|string|max:100',
            'phone'   => [
                'required',
                'string',
                'max:15',
                Rule::unique('customers')->where('company_id', $companyId)->ignore($customer->id),
            ],
            'email'   => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'aadhaar' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers')->where('company_id', $companyId)->ignore($customer->id),
            ],
            'photo'   => 'nullable|image|max:2048', // 2MB max
        ]);

        // Keep existing photo unless new one is uploaded
        $photoPath = $customer->photo;

        if ($request->hasFile('photo')) {
            // Delete old photo if it exists
            if ($customer->photo) {
                Storage::disk('public')->delete($customer->photo);
            }
            $photoPath = $request->file('photo')->store('customers', 'public');
        }

        $customer->update([
            'name'    => $request->name,
            'phone'   => $request->phone,
            'email'   => $request->email,
            'address' => $request->address,
            'aadhaar' => $request->aadhaar,
            'photo'   => $photoPath,
        ]);

        $data = $customer->toArray();
        $data['photo_url'] = $photoPath ? asset('storage/' . $photoPath) : null;

        return response()->json([
            'success' => true,
            'message' => 'Customer details updated successfully.',
            'data'    => $data,
        ]);
    }

    /**
     * Remove the specified customer from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);

        // Delete photo if exists
        if ($customer->photo) {
            Storage::disk('public')->delete($customer->photo);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully.',
        ]);
    }

    /**
     * Toggle the active status of a customer.
     */
    public function toggleActive(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->is_active = !$customer->is_active;
        $customer->save();

        return response()->json([
            'success' => true,
            'message' => 'Customer active status updated successfully.',
            'data'    => $customer
        ]);
    }
}
