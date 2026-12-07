<?php

namespace App\Support;

use Illuminate\Support\Str;

class TransactionReference
{
    public static function generate(string $service): string
    {
        $suffix = Str::upper(Str::random(12));

        return match (strtoupper($service)) {
            'LUKU' => '-CS001LU'.$suffix.'-',
            'GEPG' => 'CSCS001GE'.$suffix,
            default => throw new \InvalidArgumentException('Unsupported transaction service.'),
        };
    }

    public static function display(mixed $reference, string $service): string
    {
        $reference = trim((string) ($reference ?? ''));
        if ($reference === '') return '—';

        $service = strtoupper($service);
        if (!in_array($service, ['LUKU', 'GEPG'], true)) return $reference;

        $compact = preg_replace('/[^A-Z0-9]/', '', strtoupper($reference));
        $marker = $service === 'LUKU' ? 'CS001LU' : 'CSCS001GE';
        $position = strpos($compact, $marker);
        if ($position === false) return $reference;

        $suffix = substr($compact, $position + strlen($marker));
        if ($suffix === '') return $reference;

        return $service === 'LUKU' ? '-CS001LU'.$suffix.'-' : 'CSCS001GE'.$suffix;
    }
}
