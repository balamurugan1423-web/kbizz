<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $template->name }}</title>
    <style>
        /* Base Reset & Fonts */
        body {
            font-family: {!! $template->font_family === 'arial' ? 'Arial, Helvetica, sans-serif' : ($template->font_family === 'times' ? '"Times New Roman", Times, serif' : "'DejaVu Sans', sans-serif") !!};
            font-size: 11px;
            line-height: 1.4;
            color: #1e293b;
            margin: 0;
            padding: 10px;
        }

        /* Layout Configuration */
        .primary-color {
            color: {{ $template->primary_color }} !important;
        }
        .primary-bg {
            background-color: {{ $template->primary_color }} !important;
            color: #ffffff !important;
        }
        .primary-border {
            border-color: {{ $template->primary_color }} !important;
        }

        /* Generic Table Helpers */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        td, th {
            vertical-align: top;
            font-size: 11px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .fw-bold {
            font-weight: bold;
        }
        .text-muted {
            color: #64748b;
        }

        /* Global Classes */
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px 12px;
            background-color: #f8fafc;
            margin-bottom: 12px;
        }
        .card-title {
            font-size: 11px;
            font-weight: bold;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        
        /* Margins & Spacers */
        .mb-2 { margin-bottom: 8px; }
        .mb-3 { margin-bottom: 12px; }
        .mb-4 { margin-bottom: 16px; }
        
        /* Thermal Printing Tweaks */
        @if(strpos($template->size, 'thermal') !== false)
        body {
            padding: 2px;
            font-size: 9px;
        }
        .card {
            padding: 4px;
            margin-bottom: 6px;
        }
        td, th {
            font-size: 9px;
        }
        @endif
    </style>
</head>
<body>
    <div class="invoice-container">
        
        {{-- 1. TOP HEADER --}}
        @if(isset($sections['top_header']) && $sections['top_header']['enabled'])
            @include('pdf.invoice.sections.top_header', ['config' => $sections['top_header']])
        @endif

        {{-- 2. HEADER --}}
        @if(isset($sections['header']) && $sections['header']['enabled'])
            @include('pdf.invoice.sections.header', ['config' => $sections['header']])
        @endif

        {{-- 3. E-INVOICE (renders below header if enabled) --}}
        @if(isset($sections['einvoice']) && $sections['einvoice']['enabled'])
            @include('pdf.invoice.sections.einvoice', ['config' => $sections['einvoice']])
        @endif

        {{-- 4. ITEM TABLE --}}
        @if(isset($sections['item_table']) && $sections['item_table']['enabled'])
            @include('pdf.invoice.sections.item_table', ['config' => $sections['item_table']])
        @endif

        {{-- 5. TOTAL SUMMARY --}}
        @if(isset($sections['total_summary']) && $sections['total_summary']['enabled'])
            @include('pdf.invoice.sections.total_summary', ['config' => $sections['total_summary']])
        @endif

        {{-- 6. HSN SUMMARY --}}
        @if(isset($sections['hsn_summary']) && $sections['hsn_summary']['enabled'])
            @include('pdf.invoice.sections.hsn_summary', ['config' => $sections['hsn_summary']])
        @endif

        {{-- 7. BANK DETAILS --}}
        @if(isset($sections['bank_details']) && $sections['bank_details']['enabled'])
            @include('pdf.invoice.sections.bank_details', ['config' => $sections['bank_details']])
        @endif

        {{-- 8. PAYMENT DETAILS --}}
        @if(isset($sections['payment_details']) && $sections['payment_details']['enabled'])
            @include('pdf.invoice.sections.payment_details', ['config' => $sections['payment_details']])
        @endif

        {{-- 9. REMARKS --}}
        @if(isset($sections['remarks']) && $sections['remarks']['enabled'])
            @include('pdf.invoice.sections.remarks', ['config' => $sections['remarks']])
        @endif

        {{-- 10. SIGNATURE --}}
        @if(isset($sections['signature']) && $sections['signature']['enabled'])
            @include('pdf.invoice.sections.signature', ['config' => $sections['signature']])
        @endif

    </div>
</body>
</html>
