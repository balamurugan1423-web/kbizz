<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChitGroup;
use App\Models\ChitMember;
use App\Models\ChitAuction;
use App\Models\ChitCollection;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ChitGroupController extends Controller
{
    /**
     * Constructor setting up RBAC policies and premium plan tier protection.
     */
    public function __construct()
    {
        // Protect routes against non-premium subscription tiers
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if ($user && $user->role !== 'super_admin' && $user->company) {
                if ($user->company->plan !== 'premium') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Chit Fund management is restricted to premium plan subscriptions.'
                    ], 403);
                }
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of chit groups.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ChitGroup::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $groups = $query->withCount('members')
                        ->latest('id')
                        ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'data'    => $groups
        ]);
    }

    /**
     * Store a newly created chit group.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'name'            => 'required|string|max:100',
            'total_amount'    => 'required|numeric|min:100',
            'members_count'   => 'required|integer|min:2',
            'duration_months' => 'required|integer|min:2',
            'start_date'      => 'required|date',
        ]);

        $monthlyAmount = round($request->total_amount / $request->duration_months, 2);

        $group = ChitGroup::create([
            'company_id'      => $companyId,
            'name'            => $request->name,
            'total_amount'    => $request->total_amount,
            'monthly_amount'  => $monthlyAmount,
            'members_count'   => $request->members_count,
            'duration_months' => $request->duration_months,
            'start_date'      => $request->start_date,
            'status'          => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Chit group created successfully.',
            'data'    => $group
        ], 201);
    }

    /**
     * Display the specified chit group.
     */
    public function show(int $id): JsonResponse
    {
        $group = ChitGroup::with(['members.customer', 'auctions.winner.customer'])->findOrFail($id);
        
        // Fetch all collections grouped by month
        $collections = ChitCollection::where('chit_group_id', $id)
                                      ->with('member.customer')
                                      ->get();

        return response()->json([
            'success'     => true,
            'data'        => $group,
            'collections' => $collections
        ]);
    }

    /**
     * Delete a chit group.
     */
    public function destroy(int $id): JsonResponse
    {
        $group = ChitGroup::findOrFail($id);
        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Chit group deleted successfully.'
        ]);
    }

    /**
     * Update the specified chit group.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $group = ChitGroup::findOrFail($id);

        $request->validate([
            'name'       => 'required|string|max:100',
            'start_date' => 'required|date',
            'status'     => 'required|in:active,completed,cancelled',
        ]);

        $group->update([
            'name'       => $request->name,
            'start_date' => $request->start_date,
            'status'     => $request->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Chit group updated successfully.',
            'data'    => $group
        ]);
    }

    /**
     * Download Chit Group Collection PDF receipt.
     */
    public function downloadCollectionPdf(int $id)
    {
        $group = ChitGroup::with(['members.customer', 'auctions.winner.customer'])->findOrFail($id);
        $company = request()->user()->company;

        $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
            ->where('module', 'chit_fund')
            ->where('is_default', true)
            ->first();

        if (!$template) {
            $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
                ->where('module', 'chit_fund')
                ->first();
        }

        if (!$template) {
            $template = new \App\Models\InvoiceTemplate([
                'name' => 'Standard Default',
                'module' => 'chit_fund',
                'size' => 'A4',
                'orientation' => 'portrait',
                'primary_color' => '#6366f1',
                'font_family' => 'default',
                'sections' => \App\Models\InvoiceTemplate::getDefaultSections(),
            ]);
        }

        $paperSize = 'a4';
        if ($template->size === 'A5') {
            $paperSize = 'a5';
        }

        // Map Chit Group fields to match common invoice view parameters
        $data = new \stdClass();
        $data->customer = new \stdClass();
        $data->customer->name = $group->name;
        $data->customer->phone = '';
        $data->customer->address = 'Chit Pool Status: ' . strtoupper($group->status);
        $data->invoice_no = 'CHIT-' . $group->id;
        $data->date = $group->start_date;
        $data->due_date = $group->start_date;
        $data->total = $group->total_amount;
        $data->subtotal = $group->total_amount;
        
        $data->group_name = $group->name;
        $data->ticket_no = $group->members_count;
        $data->auction_no = $group->auctions->count();
        $data->amount = $group->total_amount;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice.master', [
            'template' => $template,
            'sections' => $template->sections,
            'company'  => $company,
            'data'     => $data,
            'module'   => 'chit',
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->download("ChitGroup_{$group->id}_Collection.pdf");
    }

    /**
     * Add a customer member to the chit group.
     */
    public function addMember(Request $request, int $id): JsonResponse
    {
        $group = ChitGroup::findOrFail($id);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
        ]);

        // Verify if client is already a member
        $exists = ChitMember::where('chit_group_id', $group->id)
                            ->where('customer_id', $request->customer_id)
                            ->where('status', 'active')
                            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'This customer is already an active member of this chit group.'
            ], 422);
        }

        // Verify if group is full
        $activeMembersCount = $group->members()->where('status', 'active')->count();
        if ($activeMembersCount >= $group->members_count) {
            return response()->json([
                'success' => false,
                'message' => 'Chit group capacity limit reached.'
            ], 422);
        }

        // Generate sequential ticket number
        $ticketNo = $activeMembersCount + 1;

        $member = ChitMember::create([
            'chit_group_id' => $group->id,
            'customer_id'   => $request->customer_id,
            'ticket_no'     => (string) $ticketNo,
            'joined_date'   => Carbon::today(),
            'status'        => 'active'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Member added successfully to ticket #' . $ticketNo,
            'data'    => $member
        ], 201);
    }

    /**
     * Remove a member from the group.
     */
    public function removeMember(int $id, int $memberId): JsonResponse
    {
        $member = ChitMember::where('chit_group_id', $id)->findOrFail($memberId);
        
        // Verify if member has won any auctions or made payments
        $hasWon = ChitAuction::where('won_by_member_id', $member->id)->exists();
        if ($hasWon) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete member who has won an auction pool.'
            ], 422);
        }

        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Member removed successfully.'
        ]);
    }

    /**
     * Record a monthly bidding auction and create collections bills.
     */
    public function recordAuction(Request $request, int $id): JsonResponse
    {
        $group = ChitGroup::findOrFail($id);
        $companyId = $request->user()->company_id;

        $request->validate([
            'month_no'          => 'required|integer|min:1|max:' . $group->duration_months,
            'won_by_member_id'  => 'required|exists:chit_members,id',
            'bid_amount'        => 'required|numeric|min:0|max:' . ($group->total_amount * 0.40), // Capped at max 40% bid discount
            'payment_method'    => 'required|in:cash,upi,bank,cheque',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        // Verify if month was already auctioned
        $exists = ChitAuction::where('chit_group_id', $group->id)
                             ->where('month_no', $request->month_no)
                             ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => "Month #{$request->month_no} auction was already completed."
            ], 422);
        }

        // Verify member belongs to group
        $member = ChitMember::where('chit_group_id', $group->id)->findOrFail($request->won_by_member_id);

        DB::beginTransaction();
        try {
            // Calculations
            $commission = round($group->total_amount * 0.05, 2); // 5% company commission
            $prizeAmount = round($group->total_amount - $request->bid_amount - $commission, 2);
            $dividendPerMember = round($request->bid_amount / $group->members_count, 2);
            
            $auction = ChitAuction::create([
                'company_id'          => $companyId,
                'chit_group_id'       => $group->id,
                'month_no'            => $request->month_no,
                'won_by_member_id'    => $request->won_by_member_id,
                'bid_amount'          => $request->bid_amount,
                'dividend_per_member' => $dividendPerMember,
                'prize_amount_paid'   => $prizeAmount,
                'payment_date'        => Carbon::today(),
                'payment_method'      => $request->payment_method,
                'payment_reference'   => $request->payment_reference,
                'status'              => 'paid',
            ]);

            // Create collection bills for all active members
            $members = $group->members()->where('status', 'active')->get();
            $installmentAmount = round($group->monthly_amount - $dividendPerMember, 2);

            foreach ($members as $m) {
                ChitCollection::create([
                    'chit_group_id'  => $group->id,
                    'chit_member_id' => $m->id,
                    'month_no'       => $request->month_no,
                    'amount'         => $installmentAmount,
                    'status'         => 'pending'
                ]);
            }

            // If it is the last month, update status to completed
            if ($request->month_no == $group->duration_months) {
                $group->update(['status' => 'completed']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Auction recorded successfully and collections generated.',
                'data'    => $auction
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to record auction.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Pay a monthly installment collection.
     */
    public function payCollection(Request $request, int $id, int $collectionId): JsonResponse
    {
        $collection = ChitCollection::where('chit_group_id', $id)->findOrFail($collectionId);

        if ($collection->status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Collection is already marked as paid.'
            ], 422);
        }

        $request->validate([
            'payment_method' => 'required|in:cash,upi,bank',
        ]);

        $collection->update([
            'status'         => 'paid',
            'paid_date'      => Carbon::today(),
            'payment_method' => $request->payment_method,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Installment marked as paid successfully.',
            'data'    => $collection
        ]);
    }
}
