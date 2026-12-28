<?php

namespace App\Support;

/**
 * Amounts are stored in cents and shown in euros.
 */
final class Money
{
    /**
     * Reads what people type: "12", "12,5", "12.50 €", "1.234,56". Null if it is no amount.
     */
    public static function parse(string $input): ?int
    {
        $value = preg_replace('/\s|€|EUR/ui', '', $input) ?? '';

        // The last separator followed by one or two digits marks the cents, all others group thousands
        if (! preg_match('/^(\d{1,3}(?:[.,]\d{3})+|\d+)(?:[.,](\d{1,2}))?$/', $value, $parts)) {
            return null;
        }

        $euros = preg_replace('/\D/', '', $parts[1]) ?? '';

        if (strlen($euros) > 9) {
            return null;
        }

        return (int) $euros * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.')."\u{A0}€";
    }

    public static function input(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
