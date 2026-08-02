@php
    $notes = $data->notes ?? '';
    $terms = $config['custom_terms'] ?? "1. Interest at the rate of 18% per annum will be charged if payment is not made within the due date.\n2. All disputes are subject to local jurisdiction.\n3. Goods once sold or pledged cannot be returned or exchanged without authorized clearance.";
@endphp

<div class="remarks-section mb-3">
    <table cellpadding="0" cellspacing="0" style="margin-bottom: 0;">
        <tr>
            @if($config['show_notes'] && $notes)
                <td style="width: 50%; padding-right: 8px;">
                    <div class="card" style="margin-bottom: 0; min-height: 55px; background-color: #f8fafc;">
                        <div class="card-title" style="font-size: 8px; color: #475569;">Special Instructions / Notes</div>
                        <div style="font-size: 9px; color: #334155; white-space: pre-line;">{{ $notes }}</div>
                    </div>
                </td>
            @endif
            @if($config['show_terms'] && $terms)
                <td style="width: {{ ($config['show_notes'] && $notes) ? '50%' : '100%' }}; padding-left: {{ ($config['show_notes'] && $notes) ? '8px' : '0' }};">
                    <div class="card" style="margin-bottom: 0; min-height: 55px; background-color: #f8fafc;">
                        <div class="card-title" style="font-size: 8px; color: #475569;">Terms & Conditions</div>
                        <div style="font-size: 8px; color: #64748b; white-space: pre-line; line-height: 1.3;">{{ $terms }}</div>
                    </div>
                </td>
            @endif
        </tr>
    </table>
</div>
