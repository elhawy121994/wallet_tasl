<?php

namespace App\Application\Services;

final class MoneyFormatter
{
    public function format(int $amountInMinorUnits, string $currency = 'SAR'): string
    {
        // SAR uses 2 decimal places (100 halalas = 1 riyal)
        $majorUnits = intval($amountInMinorUnits / 100);
        $minorUnits = $amountInMinorUnits % 100;
        
        return sprintf('%d.%02d %s', $majorUnits, $minorUnits, $currency);
    }
}



