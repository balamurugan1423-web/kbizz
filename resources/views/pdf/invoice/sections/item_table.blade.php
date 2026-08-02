@php
    $fontSize = $config['font_size'] ?? 'medium';
    $sizeClass = $fontSize === 'small' ? '8px' : ($fontSize === 'large' ? '12px' : '10px');
@endphp

<div class="item-table-section mb-3">
    @if(isset($data->items) && count($data->items) > 0)
        {{-- For modules with custom line items --}}
        <table class="data-table" style="font-size: {{ $sizeClass }}; width: 100%; border-collapse: collapse;">
            <thead>
                @if($config['style'] == 1)
                    {{-- Style 1: Outlined borders --}}
                    <tr style="border-top: 1px solid #cbd5e1; border-bottom: 2px solid {{ $template->primary_color }}; background-color: #f8fafc;">
                @elseif($config['style'] == 2)
                    {{-- Style 2: Colored header --}}
                    <tr style="background-color: {{ $template->primary_color }}; color: #ffffff;">
                @else
                    {{-- Style 3: Minimal lines --}}
                    <tr style="border-bottom: 1px solid #0f172a;">
                @endif
                    @if($config['show_sno']) <th style="padding: 6px; text-align: left;">S.No</th> @endif
                    <th style="padding: 6px; text-align: left;">Description</th>
                    @if($config['show_hsn']) <th style="padding: 6px; text-align: left;">HSN/SAC</th> @endif
                    @if($config['show_qty']) <th style="padding: 6px; text-align: right;">Qty</th> @endif
                    @if($config['show_unit']) <th style="padding: 6px; text-align: left;">Unit</th> @endif
                    @if($config['show_rate']) <th style="padding: 6px; text-align: right;">Rate</th> @endif
                    @if($config['show_discount']) <th style="padding: 6px; text-align: right;">Disc</th> @endif
                    @if($config['show_gst_percent']) <th style="padding: 6px; text-align: right;">GST%</th> @endif
                    @if($config['show_amount']) <th style="padding: 6px; text-align: right;">Amount</th> @endif
                </tr>
            </thead>
            <tbody>
                @foreach($data->items as $index => $item)
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        @if($config['show_sno'])
                            <td style="padding: 6px; vertical-align: middle;">{{ $index + 1 }}</td>
                        @endif
                        <td style="padding: 6px; vertical-align: middle;">
                            <div style="font-weight: bold; color: #1e293b;">{{ $item->description }}</div>
                            @if(isset($item->product->barcode) && $item->product->barcode)
                                <small class="text-muted" style="font-size: 8px;">Barcode: {{ $item->product->barcode }}</small>
                            @endif
                        </td>
                        @if($config['show_hsn'])
                            <td style="padding: 6px; vertical-align: middle;">{{ $item->hsn_sac ?? '9983' }}</td>
                        @endif
                        @if($config['show_qty'])
                            <td style="padding: 6px; text-align: right; vertical-align: middle;">{{ number_format($item->quantity, 0) }}</td>
                        @endif
                        @if($config['show_unit'])
                            <td style="padding: 6px; vertical-align: middle;">{{ $item->product->unit ?? 'NOS' }}</td>
                        @endif
                        @if($config['show_rate'])
                            <td style="padding: 6px; text-align: right; vertical-align: middle;">₹{{ number_format($item->unit_price, 2) }}</td>
                        @endif
                        @if($config['show_discount'])
                            <td style="padding: 6px; text-align: right; vertical-align: middle;">
                                @if(isset($item->discount) && $item->discount > 0)
                                    ₹{{ number_format($item->discount, 2) }}
                                @else
                                    ₹0.00
                                @endif
                            </td>
                        @endif
                        @if($config['show_gst_percent'])
                            <td style="padding: 6px; text-align: right; vertical-align: middle;">{{ number_format($item->gst_rate, 0) }}%</td>
                        @endif
                        @if($config['show_amount'])
                            <td style="padding: 6px; text-align: right; vertical-align: middle; font-weight: bold;">₹{{ number_format($item->total, 2) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        {{-- Fallback: For lending/receipt modules with simple values, render simulated table row details --}}
        <table class="data-table" style="font-size: {{ $sizeClass }}; width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="border-top: 1px solid #cbd5e1; border-bottom: 2px solid {{ $template->primary_color }}; background-color: #f8fafc;">
                    <th style="padding: 6px; text-align: left;">S.No</th>
                    <th style="padding: 6px; text-align: left;">Description</th>
                    <th style="padding: 6px; text-align: left;">SAC/Code</th>
                    <th style="padding: 6px; text-align: right;">Principal / Value</th>
                    @if($module === 'daily_finance' || $module === 'gold_loan')
                        <th style="padding: 6px; text-align: right;">Rate / Period</th>
                        <th style="padding: 6px; text-align: right;">Interest</th>
                    @endif
                    <th style="padding: 6px; text-align: right;">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                @if($module === 'daily_finance')
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 6px;">1</td>
                        <td style="padding: 6px;">
                            <strong>Daily Finance Loan Repayment</strong><br>
                            <small class="text-muted">Loan Account No: {{ $data->loan_no }}</small>
                        </td>
                        <td style="padding: 6px;">997113</td>
                        <td style="padding: 6px; text-align: right;">₹{{ number_format($data->principal_amount, 2) }}</td>
                        <td style="padding: 6px; text-align: right;">{{ number_format($data->interest_rate_percent, 2) }}%</td>
                        <td style="padding: 6px; text-align: right;">₹{{ number_format($data->interest_amount, 2) }}</td>
                        <td style="padding: 6px; text-align: right; font-weight: bold;">₹{{ number_format($data->total_collectable, 2) }}</td>
                    </tr>
                @elseif($module === 'gold_loan')
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 6px;">1</td>
                        <td style="padding: 6px;">
                            <strong>Gold Loan Pledge Release</strong><br>
                            <small class="text-muted">{{ $data->pledged_items }}</small>
                            <div style="font-size: 8px;" class="text-muted">Gross Wt: {{ $data->gross_weight_gms }}g | Net Wt: {{ $data->net_weight_gms }}g</div>
                        </td>
                        <td style="padding: 6px;">997113</td>
                        <td style="padding: 6px; text-align: right;">₹{{ number_format($data->principal_amount, 2) }}</td>
                        <td style="padding: 6px; text-align: right;">{{ $data->duration_days }} days @ {{ $data->interest_rate_percent }}%</td>
                        <td style="padding: 6px; text-align: right;">₹{{ number_format($data->interest_amount, 2) }}</td>
                        <td style="padding: 6px; text-align: right; font-weight: bold;">₹{{ number_format($data->principal_amount + $data->interest_amount, 2) }}</td>
                    </tr>
                @elseif($module === 'receipt')
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 6px;">1</td>
                        <td style="padding: 6px;">
                            <strong>Allotment / Advance Collection Payment Receipt</strong><br>
                            <small class="text-muted">Ref: {{ $data->reference_no }}</small>
                        </td>
                        <td style="padding: 6px;">997119</td>
                        <td style="padding: 6px; text-align: right;">₹{{ number_format($data->amount, 2) }}</td>
                        <td style="padding: 6px; text-align: right; font-weight: bold;">₹{{ number_format($data->amount, 2) }}</td>
                    </tr>
                @elseif($module === 'chit')
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 6px;">1</td>
                        <td style="padding: 6px;">
                            <strong>Chit Fund Instalment Collection</strong><br>
                            <small class="text-muted">Group: {{ $data->group_name }} | Ticket: {{ $data->ticket_no }} | Auction: #{{ $data->auction_no }}</small>
                        </td>
                        <td style="padding: 6px;">997120</td>
                        <td style="padding: 6px; text-align: right;">₹{{ number_format($data->amount, 2) }}</td>
                        <td style="padding: 6px; text-align: right; font-weight: bold;">₹{{ number_format($data->amount, 2) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    @endif
</div>
