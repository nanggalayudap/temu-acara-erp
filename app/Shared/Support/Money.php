<?php

namespace App\Shared\Support;

use InvalidArgumentException;

final class Money
{
    /**
     * Parse a decimal string or numeric value into integer cents without floating-point arithmetic.
     */
    public static function toCents(string|int|float $amount): int
    {
        $normalized = trim((string) $amount);

        if ($normalized === '' || ! is_numeric($normalized)) {
            throw new InvalidArgumentException("Invalid monetary amount: {$amount}");
        }

        $negative = str_starts_with($normalized, '-');
        if ($negative || str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }

        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');
        $whole = ltrim($whole, '0') ?: '0';
        $fractionPadded = str_pad(substr($fraction, 0, 3), 3, '0');

        $cents = ((int) $whole * 100) + (int) substr($fractionPadded, 0, 2);

        if ((int) $fractionPadded[2] >= 5) {
            $cents++;
        }

        return $negative ? -$cents : $cents;
    }

    public static function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $whole = intdiv($abs, 100);
        $fraction = str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);

        return ($negative ? '-' : '')."{$whole}.{$fraction}";
    }

    public static function add(string|int|float $a, string|int|float $b): string
    {
        return self::fromCents(self::toCents($a) + self::toCents($b));
    }

    public static function subtract(string|int|float $a, string|int|float $b): string
    {
        return self::fromCents(self::toCents($a) - self::toCents($b));
    }

    public static function multiply(string|int|float $amount, string|int|float $factor): string
    {
        $amountCents = self::toCents($amount);
        $factorMilli = self::toMilli($factor);

        $product = $amountCents * $factorMilli;
        $roundedCents = (int) round($product / 1000, 0, PHP_ROUND_HALF_UP);

        return self::fromCents($roundedCents);
    }

    public static function percentage(string|int|float $amount, string|int|float $ratePercent): string
    {
        $amountCents = self::toCents($amount);
        $rateBps = self::toCents($ratePercent);

        $product = $amountCents * $rateBps;
        $roundedCents = (int) round($product / 10000, 0, PHP_ROUND_HALF_UP);

        return self::fromCents($roundedCents);
    }

    public static function compare(string|int|float $a, string|int|float $b): int
    {
        return self::toCents($a) <=> self::toCents($b);
    }

    public static function formatIdr(string|int|float $amount): string
    {
        $cents = self::toCents($amount);
        $negative = $cents < 0;
        $whole = intdiv(abs($cents), 100);

        return ($negative ? '-' : '').'Rp '.number_format($whole, 0, ',', '.');
    }

    private static function toMilli(string|int|float $value): int
    {
        $normalized = trim((string) $value);
        $negative = str_starts_with($normalized, '-');

        if ($negative || str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }

        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');
        $fractionPadded = str_pad(substr($fraction, 0, 3), 3, '0');
        $milli = ((int) $whole * 1000) + (int) $fractionPadded;

        return $negative ? -$milli : $milli;
    }
}
