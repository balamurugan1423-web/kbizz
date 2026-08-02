<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InvoiceTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class InvoiceTemplateController extends Controller
{
    /**
     * Display a listing of the templates.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'module' => 'nullable|string',
        ]);

        $query = InvoiceTemplate::query();

        if ($request->filled('module')) {
            $query->where('module', $request->input('module'));
        }

        $templates = $query->orderBy('is_default', 'desc')
                           ->orderBy('id', 'desc')
                           ->get();

        return response()->json([
            'success' => true,
            'data'    => $templates,
        ]);
    }

    /**
     * Store a newly created template.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'module'        => 'required|string|in:sales_invoice,receipt,daily_finance,gold_loan,chit,purchase_bill,delivery_challan,pos_invoice',
            'size'          => 'required|string|in:A4,A5,thermal_58,thermal_80',
            'orientation'   => 'required|string|in:portrait,landscape',
            'primary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'font_family'   => 'required|string|in:default,arial,times',
            'sections'      => 'required|array',
        ]);

        $companyId = auth()->user()->company_id;

        // Check if this is the first template for this module
        $exists = InvoiceTemplate::where('company_id', $companyId)
                                 ->where('module', $request->input('module'))
                                 ->exists();

        $isDefault = !$exists; // Make default if it's the first one

        $template = InvoiceTemplate::create([
            'company_id'    => $companyId,
            'name'          => $request->input('name'),
            'module'        => $request->input('module'),
            'is_default'    => $isDefault,
            'size'          => $request->input('size'),
            'orientation'   => $request->input('orientation'),
            'sections'      => $request->input('sections'),
            'primary_color' => $request->input('primary_color'),
            'font_family'   => $request->input('font_family'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Template created successfully.',
            'data'    => $template,
        ], 201);
    }

    /**
     * Update the specified template.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $template = InvoiceTemplate::findOrFail($id);

        $request->validate([
            'name'          => 'sometimes|required|string|max:255',
            'size'          => 'sometimes|required|string|in:A4,A5,thermal_58,thermal_80',
            'orientation'   => 'sometimes|required|string|in:portrait,landscape',
            'primary_color' => 'sometimes|required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'font_family'   => 'sometimes|required|string|in:default,arial,times',
            'sections'      => 'sometimes|required|array',
        ]);

        $template->update($request->only([
            'name',
            'size',
            'orientation',
            'sections',
            'primary_color',
            'font_family',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Template updated successfully.',
            'data'    => $template,
        ]);
    }

    /**
     * Remove the specified template from storage.
     */
    public function destroy($id): JsonResponse
    {
        $template = InvoiceTemplate::findOrFail($id);

        if ($template->is_default) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete the default template. Please set another template as default first.',
            ], 422);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Template deleted successfully.',
        ]);
    }

    /**
     * Duplicate the specified template.
     */
    public function duplicate($id): JsonResponse
    {
        $template = InvoiceTemplate::findOrFail($id);

        $clone = $template->replicate();
        $clone->name = 'Copy of ' . $template->name;
        $clone->is_default = false;
        $clone->save();

        return response()->json([
            'success' => true,
            'message' => 'Template duplicated successfully.',
            'data'    => $clone,
        ]);
    }

    /**
     * Set the specified template as default for its module.
     */
    public function setDefault($id): JsonResponse
    {
        $template = InvoiceTemplate::findOrFail($id);
        $template->is_default = true;
        $template->save(); // The boot observor will unset others automatically

        return response()->json([
            'success' => true,
            'message' => 'Template set as default.',
            'data'    => $template,
        ]);
    }

    /**
     * Preview the template with standard mock data (GET).
     */
    public function preview($id)
    {
        $template = InvoiceTemplate::findOrFail($id);
        return $this->generatePreviewPdf($template, $template->sections);
    }

    /**
     * Preview the template with custom unsaved JSON settings (POST).
     */
    public function previewWithData(Request $request, $id)
    {
        $template = InvoiceTemplate::findOrFail($id);
        
        $request->validate([
            'sections'      => 'required|array',
            'size'          => 'required|string|in:A4,A5,thermal_58,thermal_80',
            'orientation'   => 'required|string|in:portrait,landscape',
            'primary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'font_family'   => 'required|string|in:default,arial,times',
        ]);

        $customTemplate = clone $template;
        $customTemplate->size = $request->input('size');
        $customTemplate->orientation = $request->input('orientation');
        $customTemplate->primary_color = $request->input('primary_color');
        $customTemplate->font_family = $request->input('font_family');

        return $this->generatePreviewPdf($customTemplate, $request->input('sections'));
    }

    /**
     * Shared helper to assemble preview objects and render DomPDF.
     */
    private function generatePreviewPdf(InvoiceTemplate $template, array $sections)
    {
        $company = auth()->user()->company ?? new \stdClass();
        if (!isset($company->name)) {
            $company->name = 'Trakvo Demo Business';
            $company->address = '123, Main Business Street, Chennai, Tamil Nadu - 600001';
            $company->phone = '9876543210';
            $company->email = 'billing@trakvo.in';
            $company->gst_no = '33ABCDE1234F1Z5';
        }

        $mockData = $this->getMockData($template->module, $company);

        // Determine paper format
        $paperSize = 'a4';
        if ($template->size === 'A5') {
            $paperSize = 'a5';
        } elseif ($template->size === 'thermal_58') {
            $paperSize = [0, 0, 164, 450]; // Custom dimensions for 58mm width
        } elseif ($template->size === 'thermal_80') {
            $paperSize = [0, 0, 227, 600]; // Custom dimensions for 80mm width
        }

        // Render template
        $pdf = Pdf::loadView('pdf.invoice.master', [
            'template'    => $template,
            'sections'    => $sections,
            'company'     => $company,
            'data'        => $mockData,
            'module'      => $template->module,
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->stream('Invoice_Template_Preview.pdf');
    }

    /**
     * Generate mock data structure matching standard Eloquent relationships for previewing.
     */
    private function getMockData(string $module, $company)
    {
        // 1. Create Customer
        $customer = new \stdClass();
        $customer->name = 'Senthil Kumar';
        $customer->phone = '9443210987';
        $customer->email = 'senthil@gmail.com';
        $customer->address = '14, Cross Street, Madurai - 625002, Tamil Nadu';
        $customer->aadhaar = '1234-5678-9012';

        $data = new \stdClass();
        $data->customer = $customer;

        // 2. Load module-specific transaction attributes
        if (in_array($module, ['sales_invoice', 'pos_invoice', 'purchase_bill', 'delivery_challan'])) {
            $data->invoice_no = ($module === 'sales_invoice') ? 'TRV-2026-0042' :
                                (($module === 'pos_invoice') ? 'POS-2026-0089' :
                                (($module === 'purchase_bill') ? 'PB-2026-0012' : 'DC-2026-0105'));
            $data->date = Carbon::now();
            $data->due_date = Carbon::now()->addDays(15);
            $data->subtotal = 14500.00;
            $data->gst_amount = 2610.00;
            $data->discount = 500.00;
            $data->total = 16610.00;
            $data->paid_amount = 12000.00;
            $data->due_amount = 4610.00;
            $data->notes = 'This is a computerized system tax invoice.';
            $data->sales_person = 'Bala Murugan';
            $data->vehicle_number = 'TN-58-AB-1234';
            $data->po_number = 'PO-992120';
            $data->delivery_terms = 'Deliver to Madurai warehouse directly';

            // Items
            $item1 = new \stdClass();
            $item1->description = 'Industrial Desktop Monitor Stand';
            $item1->quantity = 2.0;
            $item1->unit_price = 1500.00;
            $item1->gst_rate = 18.00;
            $item1->gst_amount = 540.00;
            $item1->total = 3540.00;
            $item1->product = (object)['unit' => 'NOS', 'barcode' => '89012345'];

            $item2 = new \stdClass();
            $item2->description = 'Premium Mechanical Keyboard (TKL)';
            $item2->quantity = 1.0;
            $item2->unit_price = 11500.00;
            $item2->gst_rate = 18.00;
            $item2->gst_amount = 2070.00;
            $item2->total = 13570.00;
            $item2->product = (object)['unit' => 'NOS', 'barcode' => '89067890'];

            $data->items = collect([$item1, $item2]);
            $data->payments = collect([
                (object)['payment_mode' => 'UPI', 'amount' => 12000.00, 'reference_no' => 'TXN99281', 'created_at' => Carbon::now()]
            ]);
        } elseif ($module === 'receipt') {
            $data->receipt_no = 'REC-2026-0042';
            $data->date = Carbon::now();
            $data->payment_mode = 'UPI GPay';
            $data->amount = 8500.00;
            $data->reference_no = 'GPAY-882710291-TXN';
            $data->notes = 'Receipt issued for Chit fund advance allotment.';
        } elseif ($module === 'daily_finance') {
            $data->loan_no = 'DF-2026-0155';
            $data->loan_date = Carbon::now();
            $data->principal_amount = 10000.00;
            $data->interest_rate_percent = 2.00;
            $data->interest_amount = 200.00;
            $data->gst_rate = 18.00;
            $data->gst_amount = 36.00;
            $data->total_collectable = 10236.00;
            $data->collected_at = Carbon::now();
            $data->status = 'collected';
            $data->notes = 'Evening collected with 18% lending service GST.';
        } elseif ($module === 'gold_loan') {
            $data->loan_no = 'GL-2026-0091';
            $data->loan_date = Carbon::now();
            $data->principal_amount = 45000.00;
            $data->interest_rate_percent = 1.25;
            $data->interest_amount = 562.50;
            $data->gross_weight_gms = 18.50;
            $data->net_weight_gms = 17.20;
            $data->pledged_items = 'Gold Bangle (22ct, 12.0g), Gold Ring (22ct, 6.5g)';
            $data->notes = 'Pledge valuation based on market gold rate.';
        } elseif ($module === 'chit') {
            $data->chit_no = 'CHIT-COLL-8891';
            $data->group_name = 'LAKSHMI-1LAKH-G1';
            $data->ticket_no = '12';
            $data->auction_no = '6';
            $data->collection_date = Carbon::now();
            $data->amount = 2500.00;
            $data->dividend_deducted = 600.00;
            $data->net_paid = 1900.00;
            $data->notes = 'Monthly chit collection instalment.';
        }

        return $data;
    }
}
