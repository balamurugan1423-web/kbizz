@php
    $ackNo = $data->ack_no ?? '112233445566778';
    $ackDate = $data->ack_date ?? \Carbon\Carbon::now()->format('d-m-Y H:i:s');
    $irn = $data->irn ?? 'd1bc88390b9b329439ca39c991a92e105e492b4502d91839281a1829e192c018';
    $qrData = "IRN:" . $irn . "|AckNo:" . $ackNo . "|AckDt:" . $ackDate;
    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qrData);
@endphp

<div class="einvoice-section mb-3">
    <div class="card" style="padding: 0; background-color: #ffffff; border: 1px solid {{ $template->primary_color }}; overflow: hidden; margin-bottom: 0;">
        <div style="background-color: {{ $template->primary_color }}; color: #ffffff; padding: 4px 10px; font-size: 8px; font-weight: bold; text-transform: uppercase;">
            GST e-Invoice Details
        </div>
        <table style="margin-bottom: 0;" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 80%; padding: 8px 12px; font-size: 10px; line-height: 1.4;">
                    <div><strong>Ack No:</strong> {{ $ackNo }} &nbsp;|&nbsp; <strong>Ack Date:</strong> {{ $ackDate }}</div>
                    <div style="margin-top: 3px; font-size: 8px; color: #64748b; word-break: break-all;">
                        <strong>IRN:</strong> {{ $irn }}
                    </div>
                </td>
                <td style="width: 20%; padding: 6px; text-align: center; vertical-align: middle; border-left: 1px solid #e2e8f0;">
                    <img src="{{ $qrCodeUrl }}" style="height: 48px; width: 48px; display: inline-block;" alt="e-Invoice QR">
                </td>
            </tr>
        </table>
    </div>
</div>
