<div class="signature-section mb-3" style="margin-top: 25px;">
    @if($config['style'] == 1)
        {{-- Style 1: Side-by-Side Signature Areas --}}
        <table cellpadding="0" cellspacing="0" style="margin-bottom: 0;">
            <tr>
                <td style="width: 50%; text-align: left; padding: 10px;">
                    <div style="font-size: 9px; color: #64748b; margin-bottom: 40px;">Customer Signature</div>
                    <div style="border-top: 1px dashed #cbd5e1; width: 150px; text-align: center; font-size: 8px; color: #94a3b8; padding-top: 3px;">
                        Authorized Signature
                    </div>
                </td>
                <td style="width: 50%; text-align: right; padding: 10px;">
                    <div style="font-size: 9px; font-weight: bold; color: #334155; margin-bottom: 40px;">
                        For {{ $company->name ?? 'Trakvo' }}
                    </div>
                    <div style="display: inline-block; border-top: 1px dashed #cbd5e1; width: 180px; text-align: center; font-size: 8px; color: #94a3b8; padding-top: 3px;">
                        Authorized Signatory / Officer
                    </div>
                </td>
            </tr>
        </table>
    @else
        {{-- Style 2: Right-aligned Box with Seal/Stamp Area --}}
        <table cellpadding="0" cellspacing="0" style="margin-bottom: 0;">
            <tr>
                <td style="width: 60%; vertical-align: bottom; padding: 10px; font-size: 8px; color: #94a3b8;">
                    * This is a computer generated invoice and requires no physical signature.
                </td>
                <td style="width: 40%; text-align: right; padding: 10px;">
                    <div class="card" style="display: inline-block; width: 220px; border: 1px solid #cbd5e1; background-color: #ffffff; text-align: center; padding: 8px 12px; margin-bottom: 0;">
                        <div style="font-size: 9px; font-weight: bold; color: #1e293b;">
                            For {{ $company->name ?? 'Trakvo' }}
                        </div>
                        <div style="height: 45px; margin: 6px 0; border: 1px dotted #e2e8f0; border-radius: 4px; line-height: 45px; font-size: 8px; color: #cbd5e1;">
                            [ Company Seal / Stamp Area ]
                        </div>
                        <div style="border-top: 1px solid #e2e8f0; font-size: 9px; color: #475569; padding-top: 4px; font-weight: bold; margin-top: 4px;">
                            Authorized Signatory
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    @endif
</div>
