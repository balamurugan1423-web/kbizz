@php
    $payMode = $data->payment_mode ?? 'N/A';
    if (isset($data->payments) && count($data->payments) > 0) {
        $payMode = $data->payments->first()->payment_mode ?? 'UPI';
    }
    
    $paidAmount = $data->paid_amount ?? $data->amount ?? 0;
    if ($module === 'daily_finance') {
        $paidAmount = $data->status === 'collected' ? $data->total_collectable : 0;
    }
    
    $dueAmount = $data->due_amount ?? 0;
    if ($module === 'daily_finance') {
        $dueAmount = $data->status === 'collected' ? 0 : $data->total_collectable;
    }
    
    $payDate = $data->collected_at ?? $data->collection_date ?? $data->date ?? \Carbon\Carbon::now();
    $formattedDate = \Carbon\Carbon::parse($payDate)->format('d-m-Y h:i A');
@endphp

<div class="payment-details-section mb-3">
    <div class="card" style="padding: 8px 12px; background-color: #fafafa; border: 1px dashed #cbd5e1; margin-bottom: 0;">
        <table style="margin-bottom: 0; font-size: 10px;" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 25%;">
                    <div style="font-size: 8px; color: #64748b; font-weight: bold; text-transform: uppercase;">Payment Mode</div>
                    <div style="font-weight: bold; color: #1e293b; margin-top: 2px;">{{ $payMode }}</div>
                </td>
                <td style="width: 30%;">
                    <div style="font-size: 8px; color: #64748b; font-weight: bold; text-transform: uppercase;">Payment Date / Time</div>
                    <div style="font-weight: bold; color: #1e293b; margin-top: 2px;">{{ $formattedDate }}</div>
                </td>
                <td style="width: 25%; text-align: right;">
                    <div style="font-size: 8px; color: #64748b; font-weight: bold; text-transform: uppercase;">Amount Paid</div>
                    <div style="font-weight: bold; color: #16a34a; margin-top: 2px; font-size: 11px;">₹{{ number_format($paidAmount, 2) }}</div>
                </td>
                <td style="width: 20%; text-align: right;">
                    <div style="font-size: 8px; color: #64748b; font-weight: bold; text-transform: uppercase;">Balance Due</div>
                    <div style="font-weight: bold; color: {{ $dueAmount > 0 ? '#ef4444' : '#64748b' }}; margin-top: 2px; font-size: 11px;">₹{{ number_format($dueAmount, 2) }}</div>
                </td>
            </tr>
        </table>
    </div>
</div>
