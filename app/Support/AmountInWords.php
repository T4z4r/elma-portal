<?php

namespace App\Support;

class AmountInWords
{
    public static function tanzanianShillings(float $amount): string
    {
        $minorUnits = max(0, (int) round($amount * 100));
        $shillings = intdiv($minorUnits, 100);
        $senti = $minorUnits % 100;
        $words = self::integer($shillings).' Tanzanian Shillings';

        if ($senti > 0) $words .= ' and '.self::integer($senti).' Senti';

        return $words.' Only';
    }

    private static function integer(int $number): string
    {
        $ones = [
            0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven',
            12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen',
            17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty', 6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'];

        if ($number < 20) return $ones[$number];
        if ($number < 100) return $tens[intdiv($number, 10)].($number % 10 ? ' '.$ones[$number % 10] : '');
        if ($number < 1000) return $ones[intdiv($number, 100)].' Hundred'.($number % 100 ? ' '.self::integer($number % 100) : '');

        foreach ([1_000_000_000 => 'Billion', 1_000_000 => 'Million', 1_000 => 'Thousand'] as $scale => $name) {
            if ($number >= $scale) return self::integer(intdiv($number, $scale)).' '.$name.($number % $scale ? ' '.self::integer($number % $scale) : '');
        }

        return (string) $number;
    }
}
