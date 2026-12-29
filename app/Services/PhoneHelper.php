<?php

namespace App\Services;

use InvalidArgumentException;

class PhoneHelper
{
    public static function normalize(string $phoneRaw): string
    {
        $digits = preg_replace('/\D+/', '', trim($phoneRaw)) ?? '';
        if (str_starts_with($digits, '639') && strlen($digits) === 12) {
            return '0' . substr($digits, 2);
        }

        return $digits;
    }

    public static function validatePhilippineMobile(string $phoneRaw, string $label = 'Mobile number'): string
    {
        $normalized = self::normalize($phoneRaw);
        if (! preg_match('/^09[0-9]{9}$/', $normalized)) {
            throw new InvalidArgumentException("{$label} must be a valid 11-digit Philippine mobile number starting with 09 (or +639).");
        }

        return $normalized;
    }
}
