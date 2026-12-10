<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class TransactionReference
{
    public static function generate(string $service): string
    {
        $service = strtoupper($service);
        $prefix = self::prefix($service);

        $number = DB::transaction(function () use ($service): int {
            DB::table('transaction_reference_sequences')->insertOrIgnore([
                'service' => $service,
                'current_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DB::table('transaction_reference_sequences')
                ->where('service', $service)
                ->lockForUpdate()
                ->first();

            $next = (int) $sequence->current_number + 1;
            if ($next > 999999999999) {
                throw new \OverflowException('The transaction reference sequence is exhausted.');
            }

            DB::table('transaction_reference_sequences')->where('service', $service)->update([
                'current_number' => $next,
                'updated_at' => now(),
            ]);

            return $next;
        });

        return $prefix.str_pad((string) $number, 12, '0', STR_PAD_LEFT);
    }

    public static function format(string $service, int $number): string
    {
        if ($number < 0 || $number > 999999999999) {
            throw new \InvalidArgumentException('Transaction reference number must fit in 12 digits.');
        }

        return self::prefix(strtoupper($service)).str_pad((string) $number, 12, '0', STR_PAD_LEFT);
    }

    public static function display(mixed $reference, string $service): string
    {
        $reference = trim((string) ($reference ?? ''));
        if ($reference === '') return '—';

        $service = strtoupper($service);
        if (!in_array($service, ['LUKU', 'GEPG'], true)) return $reference;

        $compact = preg_replace('/[^A-Z0-9]/', '', strtoupper($reference));
        $markers = $service === 'LUKU' ? ['CSLU', 'CS001LU'] : ['CSGE', 'CSCS001GE'];
        $source = $compact;
        foreach ($markers as $marker) {
            $position = strpos($compact, $marker);
            if ($position !== false) {
                $source = substr($compact, $position + strlen($marker));
                break;
            }
        }

        $suffix = preg_replace('/\D/', '', $source);
        if ($suffix === '') {
            $hash = substr(hash('sha256', $reference), 0, 10);
            $suffix = (string) (hexdec($hash) % 1000000000000);
        }
        $suffix = str_pad(substr($suffix, -12), 12, '0', STR_PAD_LEFT);

        return self::prefix($service).$suffix;
    }

    private static function prefix(string $service): string
    {
        return match ($service) {
            'LUKU' => 'CSLU',
            'GEPG' => 'CSGE',
            default => throw new \InvalidArgumentException('Unsupported transaction service.'),
        };
    }
}
