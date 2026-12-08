<?php

namespace App\Support;

class MoneyFormatter
{
    public static function format(string|int|null $amount, int $scale = 2): string
    {
        $value = (string) ($amount ?? '0');
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);
        $fraction = str_pad(substr($fraction, 0, $scale), $scale, '0');
        return ($negative ? '-' : '').$whole.($scale > 0 ? '.'.$fraction : '');
    }
}
