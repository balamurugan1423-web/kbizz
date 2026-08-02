<div class="header-section mb-3">
    @if($config['style'] == 1)
        {{-- Style 1: Billed To (Left) & Invoice Metadata (Right) --}}
        <table cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 50%; padding-right: 10px;">
                    @if($config['show_customer_bill_to'])
                        <div class="card">
                            <div class="card-title">Customer Bill To</div>
                            <div style="font-weight: bold; font-size: 12px; color: #0f172a;">{{ $data->customer->name }}</div>
                            @if(isset($data->customer->phone)) <div class="text-muted">Ph: {{ $data->customer->phone }}</div> @endif
                            @if(isset($data->customer->email)) <div class="text-muted">Email: {{ $data->customer->email }}</div> @endif
                            @if(isset($data->customer->address)) <div class="text-muted" style="margin-top: 4px;">{{ $data->customer->address }}</div> @endif
                        </div>
                    @endif
                </td>
                <td style="width: 50%; padding-left: 10px;">
                    <div class="card">
                        <div class="card-title">Invoice Details</div>
                        <table style="margin-bottom: 0;">
                            @if($config['show_invoice_no'])
                            <tr>
                                <td class="text-muted" style="padding: 2px 0;">No:</td>
                                <td class="fw-bold" style="text-align: right; padding: 2px 0;">{{ $data->invoice_no ?? $data->loan_no ?? $data->receipt_no ?? '' }}</td>
                            </tr>
                            @endif
                            @if($config['show_invoice_date'] && isset($data->date))
                            <tr>
                                <td class="text-muted" style="padding: 2px 0;">Date:</td>
                                <td class="fw-bold" style="text-align: right; padding: 2px 0;">{{ \Carbon\Carbon::parse($data->date)->format('d-m-Y') }}</td>
                            </tr>
                            @endif
                            @if($config['show_due_date'] && isset($data->due_date))
                            <tr>
                                <td class="text-muted" style="padding: 2px 0;">Due Date:</td>
                                <td class="fw-bold" style="text-align: right; padding: 2px 0; color: #ef4444;">{{ \Carbon\Carbon::parse($data->due_date)->format('d-m-Y') }}</td>
                            </tr>
                            @endif
                            @if($config['show_sales_person'] && isset($data->sales_person))
                            <tr>
                                <td class="text-muted" style="padding: 2px 0;">Salesperson:</td>
                                <td style="text-align: right; padding: 2px 0;">{{ $data->sales_person }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </td>
            </tr>
        </table>

    @elseif($config['style'] == 2)
        {{-- Style 2: 3-Column Split (Bill To, Ship To, Metadata) --}}
        <table cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 33%; padding-right: 6px;">
                    @if($config['show_customer_bill_to'])
                        <div class="card" style="min-height: 100px;">
                            <div class="card-title">Billing Address</div>
                            <div style="font-weight: bold;">{{ $data->customer->name }}</div>
                            @if(isset($data->customer->phone)) <div style="font-size: 10px;" class="text-muted">Ph: {{ $data->customer->phone }}</div> @endif
                            @if(isset($data->customer->address)) <div style="font-size: 10px; margin-top: 3px;" class="text-muted">{{ $data->customer->address }}</div> @endif
                        </div>
                    @endif
                </td>
                <td style="width: 33%; padding-right: 6px; padding-left: 6px;">
                    @if($config['show_customer_ship_to'])
                        <div class="card" style="min-height: 100px;">
                            <div class="card-title">Shipping Address</div>
                            <div style="font-weight: bold;">{{ $data->customer->name }}</div>
                            @if(isset($data->customer->address)) <div style="font-size: 10px; margin-top: 3px;" class="text-muted">{{ $data->customer->address }}</div> @endif
                            <div style="font-size: 9px; color: #64748b; font-style: italic; margin-top: 2px;">Same as billing address</div>
                        </div>
                    @endif
                </td>
                <td style="width: 34%; padding-left: 6px;">
                    <div class="card" style="min-height: 100px;">
                        <div class="card-title">Reference info</div>
                        <table style="margin-bottom: 0; font-size: 10px;">
                            @if($config['show_invoice_no'])
                                <tr><td><strong>No:</strong></td><td style="text-align:right;">{{ $data->invoice_no ?? $data->loan_no ?? $data->receipt_no ?? '' }}</td></tr>
                            @endif
                            @if($config['show_invoice_date'] && isset($data->date))
                                <tr><td><strong>Date:</strong></td><td style="text-align:right;">{{ \Carbon\Carbon::parse($data->date)->format('d-m-Y') }}</td></tr>
                            @endif
                            @if($config['show_po_number'] && isset($data->po_number))
                                <tr><td><strong>PO No:</strong></td><td style="text-align:right;">{{ $data->po_number }}</td></tr>
                            @endif
                            @if($config['show_vehicle_number'] && isset($data->vehicle_number))
                                <tr><td><strong>Vehicle:</strong></td><td style="text-align:right;">{{ $data->vehicle_number }}</td></tr>
                            @endif
                        </table>
                    </div>
                </td>
            </tr>
        </table>

    @else
        {{-- Style 3: Clean Grid Row Boxes --}}
        <div class="card mb-3" style="background-color: #ffffff; border: 1px solid #cbd5e1; padding: 0;">
            <table style="margin-bottom: 0;" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="width: 60%; padding: 12px; border-right: 1px solid #cbd5e1;">
                        <div style="font-size: 9px; color: #94a3b8; font-weight: bold; text-transform: uppercase; margin-bottom: 3px;">Recipient Details</div>
                        <div style="font-size: 13px; font-weight: bold; color: #0f172a;">{{ $data->customer->name }}</div>
                        <div style="margin-top: 3px; font-size: 10px;">
                            @if(isset($data->customer->address)) <span>{{ $data->customer->address }}</span> @endif
                            @if(isset($data->customer->phone)) <div class="text-muted" style="margin-top: 2px;">Phone: {{ $data->customer->phone }} | Email: {{ $data->customer->email ?? 'N/A' }}</div> @endif
                        </div>
                    </td>
                    <td style="width: 40%; padding: 12px; font-size: 10px;">
                        <table style="margin-bottom: 0;" cellpadding="0" cellspacing="0">
                            @if($config['show_invoice_no'])
                                <tr>
                                    <td class="text-muted" style="font-weight: bold; padding: 1px 0;">DOC NO:</td>
                                    <td class="fw-bold" style="text-align: right; color: {{ $template->primary_color }}; padding: 1px 0;">{{ $data->invoice_no ?? $data->loan_no ?? $data->receipt_no ?? '' }}</td>
                                </tr>
                            @endif
                            @if($config['show_invoice_date'] && isset($data->date))
                                <tr>
                                    <td class="text-muted" style="font-weight: bold; padding: 1px 0;">DATE:</td>
                                    <td style="text-align: right; padding: 1px 0;">{{ \Carbon\Carbon::parse($data->date)->format('d-m-Y') }}</td>
                                </tr>
                            @endif
                            @if($config['show_due_date'] && isset($data->due_date))
                                <tr>
                                    <td class="text-muted" style="font-weight: bold; padding: 1px 0;">DUE DATE:</td>
                                    <td style="text-align: right; padding: 1px 0;">{{ \Carbon\Carbon::parse($data->due_date)->format('d-m-Y') }}</td>
                                </tr>
                            @endif
                            @if($config['show_reference_no'] && isset($data->reference_no))
                                <tr>
                                    <td class="text-muted" style="font-weight: bold; padding: 1px 0;">REF ID:</td>
                                    <td style="text-align: right; padding: 1px 0;">{{ $data->reference_no }}</td>
                                </tr>
                            @endif
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @endif
</div>
