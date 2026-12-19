<?php

namespace App\Support;

/** Small helper to build uniform SEO check results (pass / warn / fail). */
class Check
{
    public static function make(string $key, string $label, string $status, int $max, string $message, ?string $fix = null, string $group = ''): array
    {
        $points = match ($status) {
            'pass' => $max,
            'warn' => (int) round($max / 2),
            default => 0,
        };

        return [
            'key' => $key,
            'group' => $group,
            'label' => $label,
            'status' => $status,
            'points' => $points,
            'max' => $max,
            'message' => $message,
            'fix' => $fix,
        ];
    }

    /** pass if within [min,max]; warn if within the wider [warnMin,warnMax]; else fail. */
    public static function range(int|float $value, int $min, int $max, int $warnMin, int $warnMax): string
    {
        if ($value >= $min && $value <= $max) {
            return 'pass';
        }

        return ($value >= $warnMin && $value <= $warnMax) ? 'warn' : 'fail';
    }

    public static function grade(int $score): string
    {
        return $score >= 80 ? 'good' : ($score >= 50 ? 'ok' : 'poor');
    }
}
