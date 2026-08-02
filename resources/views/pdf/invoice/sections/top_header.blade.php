@php
    $logoUrl = null;
    if (isset($company->logo) && $company->logo) {
        $logoUrl = public_path('storage/' . $company->logo);
    }
    if (!$logoUrl || !file_exists($logoUrl)) {
        // Fallback to Trakvo logo asset we copied
        $logoUrl = public_path('assets/trakvo_logo.png');
    }
@endphp

<div class="top-header-section mb-3" style="border-bottom: 2px solid {{ $template->primary_color }}; padding-bottom: 8px;">
    @if($config['style'] == 1)
        {{-- Style 1: Centered Header --}}
        <div class="text-center">
            @if($config['show_logo'] && $logoUrl && file_exists($logoUrl))
                <div style="margin-bottom: 6px;">
                    <img src="{{ $logoUrl }}" style="height: 35px; object-fit: contain;">
                </div>
            @endif
            @if($config['show_company_name'])
                <div style="font-size: 18px; font-weight: bold; color: #0f172a;">{{ $company->name }}</div>
            @endif
            <div class="text-muted" style="font-size: 10px; line-height: 1.3; margin-top: 4px;">
                @if($config['show_address'] && isset($company->address))
                    <div>{{ $company->address }}</div>
                @endif
                <div>
                    @if($config['show_phone'] && isset($company->phone)) Phone: {{ $company->phone }} @endif
                    @if($config['show_email'] && isset($company->email)) | Email: {{ $company->email }} @endif
                </div>
                <div>
                    @if($config['show_gstin'] && isset($company->gst_no) && $company->gst_no) 
                        <strong>GSTIN: {{ $company->gst_no }}</strong> 
                    @endif
                    @if($config['show_pan'] && isset($company->pan_no)) 
                        | <strong>PAN: {{ $company->pan_no }}</strong> 
                    @endif
                    @if($config['show_state'] && isset($company->state)) 
                        | State: {{ $company->state }}
                    @endif
                </div>
            </div>
        </div>

    @elseif($config['style'] == 2)
        {{-- Style 2: Logo Left, Details Right --}}
        <table cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 40%; vertical-align: middle;">
                    @if($config['show_logo'] && $logoUrl && file_exists($logoUrl))
                        <img src="{{ $logoUrl }}" style="height: 36px; object-fit: contain;">
                    @elseif($config['show_company_name'])
                        <div style="font-size: 18px; font-weight: bold; color: {{ $template->primary_color }};">{{ $company->name }}</div>
                    @endif
                </td>
                <td style="width: 60%; text-align: right; font-size: 10px; line-height: 1.3;">
                    @if($config['show_company_name'] && $config['show_logo'])
                        <div style="font-size: 16px; font-weight: bold; color: #0f172a;">{{ $company->name }}</div>
                    @endif
                    @if($config['show_address'] && isset($company->address))
                        <div>{{ $company->address }}</div>
                    @endif
                    <div>
                        @if($config['show_phone'] && isset($company->phone)) Phone: {{ $company->phone }} @endif
                        @if($config['show_email'] && isset($company->email)) | Email: {{ $company->email }} @endif
                    </div>
                    <div>
                        @if($config['show_gstin'] && isset($company->gst_no) && $company->gst_no) <strong>GSTIN: {{ $company->gst_no }}</strong> @endif
                        @if($config['show_pan'] && isset($company->pan_no)) | <strong>PAN: {{ $company->pan_no }}</strong> @endif
                    </div>
                </td>
            </tr>
        </table>

    @else
        {{-- Style 3: Modern Banner Split --}}
        <table cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 65%; font-size: 10px; line-height: 1.3;">
                    @if($config['show_company_name'])
                        <div style="font-size: 18px; font-weight: bold; color: {{ $template->primary_color }}; margin-bottom: 2px;">{{ $company->name }}</div>
                    @endif
                    @if($config['show_address'] && isset($company->address))
                        <div class="text-muted">{{ $company->address }}</div>
                    @endif
                    <div class="text-muted" style="margin-top: 4px;">
                        @if($config['show_phone'] && isset($company->phone)) <i class="bi bi-telephone"></i> {{ $company->phone }} @endif
                        @if($config['show_email'] && isset($company->email)) | <i class="bi bi-envelope"></i> {{ $company->email }} @endif
                    </div>
                </td>
                <td style="width: 35%; text-align: right; vertical-align: middle;">
                    @if($config['show_logo'] && $logoUrl && file_exists($logoUrl))
                        <img src="{{ $logoUrl }}" style="height: 38px; object-fit: contain;">
                    @endif
                </td>
            </tr>
        </table>
        <div style="font-size: 9px; padding: 4px 6px; background-color: #f1f5f9; border-radius: 4px; margin-top: 6px; color: #475569;">
            @if($config['show_gstin'] && isset($company->gst_no) && $company->gst_no) <strong>GSTIN:</strong> {{ $company->gst_no }} @endif
            @if($config['show_pan'] && isset($company->pan_no)) | <strong>PAN:</strong> {{ $company->pan_no }} @endif
            @if($config['show_state'] && isset($company->state)) | <strong>State:</strong> {{ $company->state }} @endif
        </div>
    @endif
</div>
