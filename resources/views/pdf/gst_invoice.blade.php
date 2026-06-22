<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>GST Tax Invoice - {{ $loan->loan_no }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 13px;
            line-height: 1.5;
            color: #333;
            margin: 0;
            padding: 10px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #d4860a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .company-name {
            font-size: 22px;
            font-weight: bold;
            color: #0b0d12;
        }
        .company-details {
            font-size: 11px;
            color: #666;
            line-height: 1.3;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            color: #d4860a;
            text-align: center;
            margin-bottom: 20px;
            letter-spacing: 1px;
        }
        .info-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table td {
            vertical-align: top;
            width: 50%;
        }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px;
            background-color: #fafafa;
        }
        .card-title {
            font-size: 12px;
            font-weight: bold;
            color: #4a5568;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .details-grid {
            width: 100%;
        }
        .details-grid td {
            padding: 3px 0;
            font-size: 12px;
        }
        .label {
            color: #718096;
            font-weight: 500;
            width: 110px;
        }
        .value {
            color: #2d3748;
            font-weight: bold;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 20px;
        }
        .data-table th {
            background-color: #f7fafc;
            border-bottom: 2px solid #edf2f7;
            padding: 8px 10px;
            text-align: left;
            font-weight: bold;
            color: #4a5568;
            font-size: 11px;
            text-transform: uppercase;
        }
        .data-table td {
            padding: 10px;
            border-bottom: 1px solid #edf2f7;
            font-size: 12px;
        }
        .highlight-row {
            background-color: #f7fafc;
            font-weight: bold;
        }
        .total-table {
            width: 50%;
            margin-left: auto;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .total-table td {
            padding: 6px 10px;
            font-size: 12px;
        }
        .total-label {
            color: #4a5568;
            font-weight: 500;
        }
        .total-value {
            text-align: right;
            font-weight: bold;
            color: #2d3748;
        }
        .footer-table {
            width: 100%;
            margin-top: 50px;
        }
        .signature-box {
            width: 200px;
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #a0aec0;
            margin-top: 45px;
            padding-top: 5px;
            font-size: 11px;
            color: #4a5568;
            font-weight: 500;
        }
        .badge {
            background-color: #def7ec;
            color: #03543f;
            border: 1px solid #bcf0da;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <table class="header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <div class="company-name">{{ $company->name }}</div>
                    <div class="company-details">
                        {{ $company->address }}<br>
                        Phone: {{ $company->phone }} | Email: {{ $company->email }}
                        @if($company->gst_no)
                            <br><strong>GSTIN: {{ $company->gst_no }}</strong>
                        @else
                            <br><strong>GSTIN: (URP / Unregistered Person)</strong>
                        @endif
                    </div>
                </td>
                <td class="text-right" style="vertical-align: bottom;">
                    <span class="badge">Paid / Collected</span>
                </td>
            </tr>
        </table>

        <!-- Document Title -->
        <div class="title">GST Tax Invoice</div>

        <!-- Meta Information Blocks -->
        <table class="info-table" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding-right: 10px;">
                    <div class="card">
                        <div class="card-title">Invoice Details</div>
                        <table class="details-grid" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="label">Invoice No:</td>
                                <td class="value">TX-{{ $loan->loan_no }}</td>
                            </tr>
                            <tr>
                                <td class="label">Loan Date:</td>
                                <td class="value">{{ $loan->loan_date->format('d-m-Y') }}</td>
                            </tr>
                            <tr>
                                <td class="label">Collection Date:</td>
                                <td class="value">{{ $loan->collected_at ? $loan->collected_at->format('d-m-Y h:i A') : now()->format('d-m-Y h:i A') }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="padding-left: 10px;">
                    <div class="card">
                        <div class="card-title">Billed To</div>
                        <table class="details-grid" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="label">Customer Name:</td>
                                <td class="value">{{ $loan->customer->name }}</td>
                            </tr>
                            <tr>
                                <td class="label">Phone:</td>
                                <td class="value">{{ $loan->customer->phone }}</td>
                            </tr>
                            @if($loan->customer->aadhaar)
                            <tr>
                                <td class="label">Aadhaar No:</td>
                                <td class="value">{{ $loan->customer->aadhaar }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Invoice Items -->
        <table class="data-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th>SAC / Description</th>
                    <th class="text-right">Taxable Value</th>
                    <th class="text-right">GST Rate</th>
                    <th class="text-right">GST Amount</th>
                    <th class="text-right">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Principal Loan Repayment (Non-Taxable)<br><small style="color:#718096">SAC: 997113 - Repayment of Loan</small></td>
                    <td class="text-right">₹{{ number_format($loan->principal_amount, 2) }}</td>
                    <td class="text-right">0%</td>
                    <td class="text-right">₹0.00</td>
                    <td class="text-right">₹{{ number_format($loan->principal_amount, 2) }}</td>
                </tr>
                <tr>
                    <td>Interest Income Earned<br><small style="color:#718096">SAC: 997113 - Financial Services (Lending)</small></td>
                    <td class="text-right">₹{{ number_format($loan->interest_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($loan->gst_rate, 2) }}%</td>
                    <td class="text-right">₹{{ number_format($loan->gst_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($loan->interest_amount + $loan->gst_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Tax Breakdown and Totals -->
        <table class="total-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="total-label">Subtotal (Principal + Interest):</td>
                <td class="total-value">₹{{ number_format($loan->principal_amount + $loan->interest_amount, 2) }}</td>
            </tr>
            <tr>
                <td class="total-label">CGST ({{ number_format($loan->gst_rate / 2, 1) }}%):</td>
                <td class="total-value">₹{{ number_format($loan->gst_amount / 2, 2) }}</td>
            </tr>
            <tr>
                <td class="total-label">SGST ({{ number_format($loan->gst_rate / 2, 1) }}%):</td>
                <td class="total-value">₹{{ number_format($loan->gst_amount / 2, 2) }}</td>
            </tr>
            <tr class="highlight-row" style="border-top: 2px solid #edf2f7; border-bottom: 2px solid #edf2f7;">
                <td class="total-label" style="font-size: 14px; font-weight: bold; color: #d4860a;">Grand Total:</td>
                <td class="total-value" style="font-size: 14px; font-weight: bold; color: #d4860a;">₹{{ number_format($loan->total_collectable, 2) }}</td>
            </tr>
        </table>

        <!-- Terms and Notes -->
        <div style="font-size: 11px; color: #718096; margin-top: 20px; border-top: 1px dashed #e2e8f0; padding-top: 10px;">
            <strong>Terms & Notes:</strong><br>
            1. This is a computer-generated GST tax invoice acknowledging receipt of repayment for Daily Finance Loan No: {{ $loan->loan_no }}.<br>
            2. Tax on interest is calculated at 18% CGST/SGST splitting (9% each) under standard lending service tax code SAC 997113.
        </div>

        <!-- Signatures -->
        <table class="footer-table" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <div class="signature-box">
                        <div class="signature-line">Customer Signature</div>
                    </div>
                </td>
                <td class="text-right">
                    <div class="signature-box" style="margin-left: auto;">
                        <div class="signature-line">Authorized Signatory</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
