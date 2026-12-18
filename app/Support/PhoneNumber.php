<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalize a phone number into clean E.164-like format (+<digits>).
     * Keeps leading '+' and strips spaces, dashes, and parentheses.
     */
    public static function normalize(string $phone): string
    {
        $trimmed = trim($phone);
        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        return $hasPlus ? '+'.$digits : '+'.$digits;
    }
}
