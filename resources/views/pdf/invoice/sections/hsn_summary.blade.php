@php
    $hsnSummary = [];
    if (isset($data->items) && count($data->items) > 0) {
        foreach ($data->items as $item) {
            $hsn = $item->hsn_sac ?? '9983';
            $rate = $item->gst_rate ?? 18.00;
            $qty = $item->quantity ?? 1;
            $unitPrice = $item->unit_price ?? 0;
            $disc = $item->discount ?? 0;
            $taxable = ($qty * $unitPrice) - $disc;
            $tax = $item->gst_amount ?? ($taxable * $rate / 100);

            if (!isset($hsnSummary[$hsn])) {
                $hsnSummary[$hsn] = [
                    'hsn' => $hsn,
                    'taxable_value' => 0,
                    'gst_rate' => $rate,
                    'cgst_rate' => $rate / 2,
                    'cgst_amount' => 0,
                    'sgst_rate' => $rate / 2,
                    'sgst_amount' => 0,
                    'total_tax' => 0,
                ];
            }
            $hsnSummary[$hsn]['taxable_value'] += $taxable;
            $hsnSummary[$hsn]['cgst_amount'] += $tax / 2;
            $hsnSummary[$hsn]['sgst_amount'] += $tax / 2;
            $hsnSummary[$hsn]['total_tax'] += $tax;
        }
    } else {
        // Fallback mock HSN summary for lending/receipt modules
        $hsnSummary['997113'] = [
            'hsn' => '997113',
            'taxable_value' => $data->principal_amount ?? $data->amount ?? 0,
            'gst_rate' => 18.00,
            'cgst_rate' => 9.00,
            'cgst_amount' => ($data->gst_amount ?? 0) / 2,
            'sgst_rate' => 9.00,
            'sgst_amount' => ($data->gst_amount ?? 0) / 2,
            'total_tax' => $data->gst_amount ?? 0,
        ];
    }
@endphp

<div class="hsn-summary-section mb-3">
    <div style="font-size: 10px; font-weight: bold; color: #475569; margin-bottom: 4px; border-bottom: 1px solid #cbd5e1; padding-bottom: 2px;">
        HSN / SAC TAX SUMMARY
    </div>
    
    @if($config['style'] == 1)
        {{-- Style 1: Table Grid --}}
        <table class="hsn-table" style="width: 100%; border-collapse: collapse; font-size: 9px;">
            <thead>
                <tr style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 4px 6px; text-align: left;">HSN/SAC</th>
                    <th style="padding: 4px 6px; text-align: right;">Taxable Value</th>
                    <th style="padding: 4px 6px; text-align: right;">CGST Rate</th>
                    <th style="padding: 4px 6px; text-align: right;">CGST Amt</th>
                    <th style="padding: 4px 6px; text-align: right;">SGST Rate</th>
                    <th style="padding: 4px 6px; text-align: right;">SGST Amt</th>
                    <th style="padding: 4px 6px; text-align: right;">Total Tax</th>
                </tr>
            </thead>
            <tbody>
                @php 
                    $totalTaxable = 0;
                    $totalCGST = 0;
                    $totalSGST = 0;
                    $totalTaxAmt = 0;
                @endphp
                @foreach($hsnSummary as $summary)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 4px 6px;">{{ $summary['hsn'] }}</td>
                        <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($summary['taxable_value'], 2) }}</td>
                        <td style="padding: 4px 6px; text-align: right;">{{ number_format($summary['cgst_rate'], 1) }}%</td>
                        <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($summary['cgst_amount'], 2) }}</td>
                        <td style="padding: 4px 6px; text-align: right;">{{ number_format($summary['sgst_rate'], 1) }}%</td>
                        <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($summary['sgst_amount'], 2) }}</td>
                        <td style="padding: 4px 6px; text-align: right; font-weight: bold;">₹{{ number_format($summary['total_tax'], 2) }}</td>
                    </tr>
                    @php
                        $totalTaxable += $summary['taxable_value'];
                        $totalCGST += $summary['cgst_amount'];
                        $totalSGST += $summary['sgst_amount'];
                        $totalTaxAmt += $summary['total_tax'];
                    @endphp
                @endforeach
                <tr style="background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1; font-weight: bold;">
                    <td style="padding: 4px 6px;">Total</td>
                    <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($totalTaxable, 2) }}</td>
                    <td style="padding: 4px 6px; text-align: right;">-</td>
                    <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($totalCGST, 2) }}</td>
                    <td style="padding: 4px 6px; text-align: right;">-</td>
                    <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($totalSGST, 2) }}</td>
                    <td style="padding: 4px 6px; text-align: right;">₹{{ number_format($totalTaxAmt, 2) }}</td>
                </tr>
            </tbody>
        </table>

    @else
        {{-- Style 2: Clean Split Rows (Minimalist) --}}
        <div style="font-size: 9px; padding: 4px 8px; border: 1px solid #e2e8f0; border-radius: 4px; background-color: #ffffff;">
            @foreach($hsnSummary as $summary)
                <div style="padding: 4px 0; border-bottom: 1px dashed #f1f5f9; clear: both; overflow: hidden;">
                    <span style="float: left; font-weight: bold; color: {{ $template->primary_color }}">HSN {{ $summary['hsn'] }}</span>
                    <span style="float: right;">
                        Taxable: ₹{{ number_format($summary['taxable_value'], 2) }} | 
                        CGST ({{ number_format($summary['cgst_rate'], 1) }}%): ₹{{ number_format($summary['cgst_amount'], 2) }} | 
                        SGST ({{ number_format($summary['sgst_rate'], 1) }}%): ₹{{ number_format($summary['sgst_amount'], 2) }} | 
                        Total: <strong>₹{{ number_format($summary['total_tax'], 2) }}</strong>
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
