@php
    if (!function_exists('numberToWordsEnglish')) {
        function numberToWordsEnglish($number) {
            $hyphen      = '-';
            $conjunction = ' and ';
            $separator   = ', ';
            $negative    = 'negative ';
            $decimal     = ' point ';
            $dictionary  = array(
                0                   => 'zero',
                1                   => 'one',
                2                   => 'two',
                3                   => 'three',
                4                   => 'four',
                5                   => 'five',
                6                   => 'six',
                7                   => 'seven',
                8                   => 'eight',
                9                   => 'nine',
                10                  => 'ten',
                11                  => 'eleven',
                12                  => 'twelve',
                13                  => 'thirteen',
                14                  => 'fourteen',
                15                  => 'fifteen',
                16                  => 'sixteen',
                17                  => 'seventeen',
                18                  => 'eighteen',
                19                  => 'nineteen',
                20                  => 'twenty',
                30                  => 'thirty',
                40                  => 'forty',
                50                  => 'fifty',
                60                  => 'sixty',
                70                  => 'seventy',
                80                  => 'eighty',
                90                  => 'ninety',
                100                 => 'hundred',
                1000                => 'thousand',
                100000              => 'lakh',
                10000000            => 'crore'
            );

            if (!is_numeric($number)) {
                return '';
            }

            if ($number < 0) {
                return $negative . numberToWordsEnglish(abs($number));
            }

            $string = $fraction = null;

            if (strpos($number, '.') !== false) {
                list($number, $fraction) = explode('.', $number);
            }

            switch (true) {
                case $number < 21:
                    $string = $dictionary[$number];
                    break;
                case $number < 100:
                    $tens   = ((int) ($number / 10)) * 10;
                    $units  = $number % 10;
                    $string = $dictionary[$tens];
                    if ($units) {
                        $string .= $hyphen . $dictionary[$units];
                    }
                    break;
                case $number < 1000:
                    $hundreds  = (int) ($number / 100);
                    $remainder = $number % 100;
                    $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
                    if ($remainder) {
                        $string .= $conjunction . numberToWordsEnglish($remainder);
                    }
                    break;
                case $number < 100000:
                    $thousands = (int) ($number / 1000);
                    $remainder = $number % 1000;
                    $string = numberToWordsEnglish($thousands) . ' ' . $dictionary[1000];
                    if ($remainder) {
                        $string .= $separator . numberToWordsEnglish($remainder);
                    }
                    break;
                case $number < 10000000:
                    $lakhs = (int) ($number / 100000);
                    $remainder = $number % 100000;
                    $string = numberToWordsEnglish($lakhs) . ' ' . $dictionary[100000];
                    if ($remainder) {
                        $string .= $separator . numberToWordsEnglish($remainder);
                    }
                    break;
                default:
                    $crores = (int) ($number / 10000000);
                    $remainder = $number % 10000000;
                    $string = numberToWordsEnglish($crores) . ' ' . $dictionary[10000000];
                    if ($remainder) {
                        $string .= $separator . numberToWordsEnglish($remainder);
                    }
                    break;
            }

            if (null !== $fraction && is_numeric($fraction) && (int)$fraction > 0) {
                $string .= $decimal;
                $words = array();
                foreach (str_split((string)$fraction) as $number) {
                    $words[] = $dictionary[$number];
                }
                $string .= implode(' ', $words);
            }

            return $string;
        }
    }

    if (!function_exists('numberToWordsTamil')) {
        function numberToWordsTamil($number) {
            $dictionary = array(
                0 => 'பூஜ்யம்', 1 => 'ஒன்று', 2 => 'இரண்டு', 3 => 'மூன்று', 4 => 'நான்கு', 
                5 => 'ஐந்து', 6 => 'ஆறு', 7 => 'ஏழு', 8 => 'எட்டு', 9 => 'ஒன்பது',
                10 => 'பத்து', 11 => 'பதினொன்று', 12 => 'பன்னிரண்டு', 13 => 'பதின்மூன்று', 
                14 => 'பதினான்கு', 15 => 'பதினைந்து', 16 => 'பதினாறு', 17 => 'பதினேழு', 
                18 => 'பதினெட்டு', 19 => 'பத்தொன்பது', 20 => 'இருபது', 30 => 'முப்பது', 
                40 => 'நாற்பது', 50 => 'ஐம்பது', 60 => 'அறுபது', 70 => 'எழுபது', 
                80 => 'எண்பது', 90 => 'தொண்ணூறு'
            );
            
            $tensPrefix = array(
                20 => 'இருபத்தி', 30 => 'முப்பத்தி', 40 => 'நாற்பத்தி', 
                50 => 'ஐம்பத்தி', 60 => 'அறுபத்தி', 70 => 'எழுபத்தி', 
                80 => 'எண்பத்தி', 90 => 'தொண்ணூற்றி'
            );

            $hundreds = array(
                100 => 'நூறு', 200 => 'இருநூறு', 300 => 'முன்னூறு', 400 => 'நானூறு',
                500 => 'ஐந்நூறு', 600 => 'அறுநூறு', 700 => 'எழுநூறு', 800 => 'எண்ணூறு',
                900 => 'தொள்ளாயிரம்'
            );
            
            $hundredsPrefix = array(
                100 => 'நூற்றி', 200 => 'இருநூற்றி', 300 => 'முன்னூற்றி', 400 => 'நானூற்றி',
                500 => 'ஐந்நூற்றி', 600 => 'அறுநூற்றி', 700 => 'எழுநூற்றி', 800 => 'எண்ணூற்றி',
                900 => 'தொள்ளாயிரத்து'
            );

            if ($number < 21) {
                return $dictionary[$number];
            }
            if ($number < 100) {
                $tens = ((int) ($number / 10)) * 10;
                $units = $number % 10;
                if ($units == 0) {
                    return $dictionary[$tens];
                }
                return $tensPrefix[$tens] . ' ' . $dictionary[$units];
            }
            if ($number < 1000) {
                $hund = ((int) ($number / 100)) * 100;
                $rem = $number % 100;
                if ($rem == 0) {
                    return $hundreds[$hund];
                }
                return $hundredsPrefix[$hund] . ' ' . numberToWordsTamil($rem);
            }
            if ($number < 100000) {
                $thousandVal = (int) ($number / 1000);
                $rem = $number % 1000;
                if ($thousandVal == 1 && $rem == 0) {
                    return 'ஆயிரம்';
                }
                if ($rem == 0) {
                    return numberToWordsTamil($thousandVal) . ' ஆயிரம்';
                }
                $tWordPrefix = ($thousandVal == 1) ? 'ஆயிரத்து' : (numberToWordsTamil($thousandVal) . ' ஆயிரத்து');
                return $tWordPrefix . ' ' . numberToWordsTamil($rem);
            }
            if ($number < 10000000) {
                $lakhVal = (int) ($number / 100000);
                $rem = $number % 100000;
                if ($rem == 0) {
                    return numberToWordsTamil($lakhVal) . ' லட்சம்';
                }
                return (numberToWordsTamil($lakhVal) . ' லட்சத்து') . ' ' . numberToWordsTamil($rem);
            }
            
            $croreVal = (int) ($number / 10000000);
            $rem = $number % 10000000;
            if ($rem == 0) {
                return numberToWordsTamil($croreVal) . ' கோடி';
            }
            return (numberToWordsTamil($croreVal) . ' கோடியே') . ' ' . numberToWordsTamil($rem);
        }
    }

    $subtotal = $data->subtotal ?? $data->principal_amount ?? $data->amount ?? 0;
    $discount = $data->discount ?? 0;
    $gstAmount = $data->gst_amount ?? $data->interest_amount ?? 0; // fallback to interest for loan/finance
    $grandTotal = $data->total ?? $data->total_collectable ?? ($subtotal + $gstAmount - $discount);
    
    // Split GST equally into CGST & SGST for local state transactions (standard representation)
    $cgst = $gstAmount / 2;
    $sgst = $gstAmount / 2;

    $roundOff = 0;
    $actualTotal = $subtotal - $discount + $gstAmount;
    if (floor($actualTotal) !== $actualTotal) {
        $rounded = round($actualTotal);
        $roundOff = $rounded - $actualTotal;
        $grandTotal = $rounded;
    }

    $amountWordEnglish = '';
    $amountWordTamil = '';
    
    $wholeNumber = (int)floor($grandTotal);
    $paise = (int)round(($grandTotal - $wholeNumber) * 100);

    if ($wholeNumber > 0) {
        $amountWordEnglish = ucwords(numberToWordsEnglish($wholeNumber)) . ' Rupees';
        if ($paise > 0) {
            $amountWordEnglish .= ' and ' . ucwords(numberToWordsEnglish($paise)) . ' Paise';
        }
        $amountWordEnglish .= ' Only';

        $amountWordTamil = 'ரூபாய் ' . numberToWordsTamil($wholeNumber);
        if ($paise > 0) {
            $amountWordTamil .= ' மற்றும் ' . numberToWordsTamil($paise) . ' பைசா';
        }
        $amountWordTamil .= ' மட்டும்';
    }
@endphp

<div class="total-summary-section mb-3">
    @if($config['style'] == 1)
        {{-- Style 1: Right-aligned Box/Sidebar --}}
        <table cellpadding="0" cellspacing="0" style="margin-bottom: 8px;">
            <tr>
                <td style="width: 55%; padding-right: 15px;">
                    {{-- Left side of summary - Amount in Words & Notes --}}
                    @if(isset($config['amount_in_words']) && $config['amount_in_words'] !== 'none')
                        <div class="card" style="margin-bottom: 6px; background-color: #fafafa;">
                            <div class="card-title" style="font-size: 8px;">Amount in Words</div>
                            @if($config['amount_in_words'] === 'english' || $config['amount_in_words'] === 'dual')
                                <div style="font-size: 10px; font-weight: bold; color: #334155; margin-bottom: 2px;">
                                    {{ $amountWordEnglish }}
                                </div>
                            @endif
                            @if($config['amount_in_words'] === 'tamil' || $config['amount_in_words'] === 'dual')
                                <div style="font-size: 10px; font-weight: bold; color: {{ $template->primary_color }};">
                                    {{ $amountWordTamil }}
                                </div>
                            @endif
                        </div>
                    @endif
                    
                    @if(isset($data->notes) && $data->notes)
                        <div style="font-size: 9px; color: #64748b; font-style: italic; margin-top: 4px;">
                            <strong>Note:</strong> {{ $data->notes }}
                        </div>
                    @endif
                </td>
                <td style="width: 45%;">
                    {{-- Right side - Table of numbers --}}
                    <div class="card" style="padding: 6px 10px; background-color: #ffffff; border: 1px solid #e2e8f0;">
                        <table style="margin-bottom: 0; font-size: 10px;">
                            @if($config['show_subtotal'])
                                <tr>
                                    <td class="text-muted" style="padding: 3px 0;">Subtotal:</td>
                                    <td class="text-right fw-bold" style="padding: 3px 0;">₹{{ number_format($subtotal, 2) }}</td>
                                </tr>
                            @endif
                            @if($config['show_discount'] && $discount > 0)
                                <tr>
                                    <td class="text-muted" style="padding: 3px 0;">Discount:</td>
                                    <td class="text-right fw-bold" style="padding: 3px 0; color: #16a34a;">-₹{{ number_format($discount, 2) }}</td>
                                </tr>
                            @endif
                            @if($config['show_tax'] && $gstAmount > 0)
                                @if($module === 'sales_invoice' || $module === 'pos_invoice' || $module === 'purchase_bill')
                                    <tr>
                                        <td class="text-muted" style="padding: 2px 0;">CGST:</td>
                                        <td class="text-right" style="padding: 2px 0;">₹{{ number_format($cgst, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted" style="padding: 2px 0;">SGST:</td>
                                        <td class="text-right" style="padding: 2px 0;">₹{{ number_format($sgst, 2) }}</td>
                                    </tr>
                                @else
                                    <tr>
                                        <td class="text-muted" style="padding: 3px 0;">Interest / GST:</td>
                                        <td class="text-right" style="padding: 3px 0;">₹{{ number_format($gstAmount, 2) }}</td>
                                    </tr>
                                @endif
                            @endif
                            @if($config['show_round_off'] && $roundOff != 0)
                                <tr>
                                    <td class="text-muted" style="padding: 3px 0;">Round Off:</td>
                                    <td class="text-right" style="padding: 3px 0;">{{ $roundOff > 0 ? '+' : '' }}₹{{ number_format($roundOff, 2) }}</td>
                                </tr>
                            @endif
                            <tr style="border-top: 1px solid #cbd5e1;">
                                <td class="fw-bold" style="padding: 6px 0; font-size: 12px; color: {{ $template->primary_color }};">Grand Total:</td>
                                <td class="text-right fw-bold" style="padding: 6px 0; font-size: 13px; color: {{ $template->primary_color }};">₹{{ number_format($grandTotal, 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

    @else
        {{-- Style 2: Horizontal Columns Grid --}}
        <div class="card" style="padding: 0; background-color: #ffffff; border: 1px solid #cbd5e1;">
            <table style="margin-bottom: 0;" cellpadding="0" cellspacing="0">
                <tr style="background-color: #f8fafc; border-bottom: 1px solid #cbd5e1;">
                    @if($config['show_subtotal'])
                        <th style="padding: 8px; text-align: center; border-right: 1px solid #cbd5e1; font-size: 9px; color: #475569;">SUBTOTAL</th>
                    @endif
                    @if($config['show_discount'] && $discount > 0)
                        <th style="padding: 8px; text-align: center; border-right: 1px solid #cbd5e1; font-size: 9px; color: #475569;">DISCOUNT</th>
                    @endif
                    @if($config['show_tax'] && $gstAmount > 0)
                        <th style="padding: 8px; text-align: center; border-right: 1px solid #cbd5e1; font-size: 9px; color: #475569;">GST TAX</th>
                    @endif
                    @if($config['show_round_off'] && $roundOff != 0)
                        <th style="padding: 8px; text-align: center; border-right: 1px solid #cbd5e1; font-size: 9px; color: #475569;">ROUND OFF</th>
                    @endif
                    <th style="padding: 8px; text-align: center; background-color: {{ $template->primary_color }}; color: #ffffff; font-size: 10px;">TOTAL AMOUNT</th>
                </tr>
                <tr>
                    @if($config['show_subtotal'])
                        <td style="padding: 10px; text-align: center; border-right: 1px solid #cbd5e1; font-weight: bold; font-size: 11px;">₹{{ number_format($subtotal, 2) }}</td>
                    @endif
                    @if($config['show_discount'] && $discount > 0)
                        <td style="padding: 10px; text-align: center; border-right: 1px solid #cbd5e1; font-weight: bold; font-size: 11px; color: #16a34a;">-₹{{ number_format($discount, 2) }}</td>
                    @endif
                    @if($config['show_tax'] && $gstAmount > 0)
                        <td style="padding: 10px; text-align: center; border-right: 1px solid #cbd5e1; font-weight: bold; font-size: 11px;">₹{{ number_format($gstAmount, 2) }}</td>
                    @endif
                    @if($config['show_round_off'] && $roundOff != 0)
                        <td style="padding: 10px; text-align: center; border-right: 1px solid #cbd5e1; font-size: 11px;">{{ $roundOff > 0 ? '+' : '' }}₹{{ number_format($roundOff, 2) }}</td>
                    @endif
                    <td style="padding: 10px; text-align: center; font-weight: bold; font-size: 14px; color: {{ $template->primary_color }};">₹{{ number_format($grandTotal, 2) }}</td>
                </tr>
            </table>
        </div>
        
        @if(isset($config['amount_in_words']) && $config['amount_in_words'] !== 'none')
            <div style="font-size: 10px; margin-top: 6px; padding: 4px 8px; border-left: 3px solid {{ $template->primary_color }}; background-color: #f8fafc;">
                @if($config['amount_in_words'] === 'english' || $config['amount_in_words'] === 'dual')
                    <div><strong>In English:</strong> {{ $amountWordEnglish }}</div>
                @endif
                @if($config['amount_in_words'] === 'tamil' || $config['amount_in_words'] === 'dual')
                    <div style="margin-top: 2px;"><strong>தமிழ் வடிவம்:</strong> {{ $amountWordTamil }}</div>
                @endif
            </div>
        @endif
    @endif
</div>
