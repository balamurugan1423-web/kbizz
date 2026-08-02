@php
    $bankName = $company->bank_name ?? 'State Bank of India';
    $accNo = $company->account_no ?? '330100220033';
    $ifsc = $company->ifsc_code ?? 'SBIN0004321';
    $branch = $company->bank_branch ?? 'Anna Nagar, Chennai';
    $upiId = $company->upi_id ?? 'trakvo@upi';
    
    $amount = $data->total ?? $data->total_collectable ?? ($data->amount ?? 0);
    $upiPayUrl = "upi://pay?pa=" . urlencode($upiId) . "&pn=" . urlencode($company->name ?? 'Trakvo') . "&am=" . urlencode(number_format($amount, 2, '.', '')) . "&cu=INR";
    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($upiPayUrl);
@endphp

<div class="bank-details-section mb-3">
    @if($config['style'] == 1)
        {{-- Style 1: Bank Summary Card --}}
        <div class="card" style="padding: 10px; background-color: #ffffff; border: 1px solid #cbd5e1;">
            <div class="card-title">Bank Account Details (For Payments)</div>
            <table style="margin-bottom: 0; font-size: 10px;">
                <tr>
                    <td style="width: 25%; color: #64748b; font-weight: bold; padding: 2px 0;">Bank Name:</td>
                    <td style="width: 75%; font-weight: bold; padding: 2px 0;">{{ $bankName }}</td>
                </tr>
                <tr>
                    <td style="color: #64748b; font-weight: bold; padding: 2px 0;">Account No:</td>
                    <td style="font-weight: bold; color: {{ $template->primary_color }}; padding: 2px 0;">{{ $accNo }}</td>
                </tr>
                <tr>
                    <td style="color: #64748b; font-weight: bold; padding: 2px 0;">IFSC Code:</td>
                    <td style="font-weight: bold; padding: 2px 0;">{{ $ifsc }}</td>
                </tr>
                @if(isset($branch) && $branch)
                <tr>
                    <td style="color: #64748b; font-weight: bold; padding: 2px 0;">Branch:</td>
                    <td style="padding: 2px 0;">{{ $branch }}</td>
                </tr>
                @endif
                @if(isset($upiId) && $upiId)
                <tr>
                    <td style="color: #64748b; font-weight: bold; padding: 2px 0;">UPI ID:</td>
                    <td style="padding: 2px 0;">{{ $upiId }}</td>
                </tr>
                @endif
            </table>
        </div>
    @else
        {{-- Style 2: Two-Column - Bank Details Left, UPI QR Right --}}
        <table cellpadding="0" cellspacing="0" class="bank-upi-table">
            <tr>
                <td style="width: 70%; padding-right: 10px;">
                    <div class="card" style="min-height: 80px; padding: 8px 12px; background-color: #ffffff; border: 1px solid #cbd5e1; margin-bottom: 0;">
                        <div class="card-title">Bank Transfer Info</div>
                        <div style="font-size: 10px; line-height: 1.4;">
                            <div><strong>Bank:</strong> {{ $bankName }}</div>
                            <div style="margin-top: 2px;"><strong>A/C No:</strong> <span style="font-weight: bold; font-size: 11px; color: {{ $template->primary_color }};">{{ $accNo }}</span></div>
                            <div style="margin-top: 2px;"><strong>IFSC:</strong> {{ $ifsc }} ({{ $branch }})</div>
                            @if($upiId)
                                <div style="margin-top: 2px; font-size: 9px; color: #64748b;">UPI: {{ $upiId }}</div>
                            @endif
                        </div>
                    </div>
                </td>
                <td style="width: 30%; text-align: center; vertical-align: middle;">
                    <div class="card" style="min-height: 80px; padding: 6px; background-color: #ffffff; border: 1px solid #cbd5e1; margin-bottom: 0; text-align: center;">
                        <div style="font-size: 8px; font-weight: bold; color: #64748b; margin-bottom: 3px; text-transform: uppercase;">Scan to Pay UPI</div>
                        <img src="{{ $qrCodeUrl }}" style="height: 65px; width: 65px; display: inline-block;" alt="UPI QR Code">
                    </div>
                </td>
            </tr>
        </table>
    @endif
</div>
