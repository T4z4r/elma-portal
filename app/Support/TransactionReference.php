<?php

namespace App\Support;

class TransactionReference
{
    public static function generate(string $service): string
    {
        $suffix = str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);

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
        $source = $position === false ? $reference : substr($compact, $position + strlen($marker));
        $suffix = preg_replace('/\D/', '', $source);
        if ($suffix === '') {
            $hash = substr(hash('sha256', $reference), 0, 10);
            $suffix = (string) (hexdec($hash) % 1000000000000);
        }
        $suffix = str_pad(substr($suffix, -12), 12, '0', STR_PAD_LEFT);

        return $service === 'LUKU' ? '-CS001LU'.$suffix.'-' : 'CSCS001GE'.$suffix;
    }
}
