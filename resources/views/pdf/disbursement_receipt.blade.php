<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Disbursement Receipt - {{ $loan->loan_no }}</title>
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
            margin-bottom: 30px;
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
            background-color: #fcfcfc;
            font-weight: bold;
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
            background-color: #ebf8ff;
            color: #2b6cb0;
            border: 1px solid #bee3f8;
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
                            <br>GSTIN: {{ $company->gst_no }}
                        @endif
                    </div>
                </td>
                <td class="text-right" style="vertical-align: bottom;">
                    <span class="badge">Disbursed</span>
                </td>
            </tr>
        </table>

        <!-- Document Title -->
        <div class="title">Daily Finance - Disbursement Receipt</div>

        <!-- Meta Information Blocks -->
        <table class="info-table" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding-right: 10px;">
                    <div class="card">
                        <div class="card-title">Receipt Details</div>
                        <table class="details-grid" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="label">Loan No:</td>
                                <td class="value">{{ $loan->loan_no }}</td>
                            </tr>
                            <tr>
                                <td class="label">Disbursement Date:</td>
                                <td class="value">{{ $loan->loan_date->format('d-m-Y') }}</td>
                            </tr>
                            <tr>
                                <td class="label">Time:</td>
                                <td class="value">{{ $loan->disbursed_at ? $loan->disbursed_at->format('h:i A') : 'Morning' }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="padding-left: 10px;">
                    <div class="card">
                        <div class="card-title">Customer Ledger</div>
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

        <!-- Financial Breakdown -->
        <table class="data-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-right">Rate / Terms</th>
                    <th class="text-right">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Principal Loan Amount Disbursed (Morning)</td>
                    <td class="text-right">-</td>
                    <td class="text-right fw-bold" style="font-weight: bold;">₹{{ number_format($loan->principal_amount, 2) }}</td>
                </tr>
                <tr>
                    <td>Configured Interest Rate</td>
                    <td class="text-right">{{ number_format($loan->interest_rate_percent, 2) }}% / Day</td>
                    <td class="text-right">-</td>
                </tr>
                <tr class="highlight-row">
                    <td>Expected Collection Principal (Evening)</td>
                    <td class="text-right">-</td>
                    <td class="text-right">₹{{ number_format($loan->principal_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Terms and Notes -->
        <div style="font-size: 11px; color: #718096; margin-top: 20px; border-top: 1px dashed #e2e8f0; padding-top: 10px;">
            <strong>Declaration & Terms:</strong><br>
            1. The borrower acknowledges receipt of the principal amount in full in cash/bank transfer.<br>
            2. The borrower agrees to pay the principal amount along with interest and applicable GST in the evening of the same day.<br>
            3. GST Tax Invoice will be generated upon repayment collection.
        </div>

        <!-- Signatures -->
        <table class="footer-table" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <div class="signature-box">
                        <div class="signature-line">Borrower Signature</div>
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
