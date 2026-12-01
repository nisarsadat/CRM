<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    public static function normalize(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (is_int($value)) {
            return bcadd((string) $value, '0', 2);
        }

        if (is_float($value)) {
            return number_format($value, 2, '.', '');
        }

        $value = str_replace([',', ' '], '', trim((string) $value));

        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException('Invalid monetary value.');
        }

        return self::round(bcadd($value, '0', 4));
    }

    public static function round(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $absolute = ltrim($value, '-');
        $rounded = bcadd($absolute, '0.005', 2);

        return $negative ? '-'.$rounded : $rounded;
    }

    public static function add(mixed $left, mixed $right): string
    {
        return bcadd(self::normalize($left), self::normalize($right), 2);
    }

    public static function sub(mixed $left, mixed $right): string
    {
        return bcsub(self::normalize($left), self::normalize($right), 2);
    }

    public static function mul(mixed $left, mixed $right): string
    {
        return self::round(bcmul(self::normalize($left), self::normalize($right), 4));
    }

    public static function cmp(mixed $left, mixed $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), 2);
    }

    public static function min(mixed $left, mixed $right): string
    {
        return self::cmp($left, $right) <= 0 ? self::normalize($left) : self::normalize($right);
    }

    public static function isPositive(mixed $value): bool
    {
        return self::cmp($value, '0') === 1;
    }

    public static function isZero(mixed $value): bool
    {
        return self::cmp($value, '0') === 0;
    }

    public static function sum(iterable $values): string
    {
        $total = '0.00';

        foreach ($values as $value) {
            $total = self::add($total, $value);
        }

        return $total;
    }

    public static function format(mixed $value): string
    {
        return config('crm.currency_symbol').number_format((float) self::normalize($value), 2, '.', ',');
    }
}
