<?php

namespace App\Support;

class PaymentStatus
{
    public static function normalize(mixed $status): string
    {
        return strtoupper(trim((string) $status));
    }

    public static function isSuccessful(mixed $status): bool
    {
        return in_array(self::normalize($status), ['SUCCESS', 'ACCEPTED'], true);
    }

    public static function label(mixed $status): string
    {
        $status = self::normalize($status);
        return $status === 'ACCEPTED' ? 'SUCCESS (ACCEPTED)' : ($status !== '' ? $status : 'UNKNOWN');
    }
}
