<?php

namespace App\Support;

/** Units of measurement for fruit quantities. */
class Units
{
    public const LIST = [
        'kg' => ['label' => 'Kilogram (kg)', 'one' => 'kg', 'many' => 'kg', 'step' => '0.01'],
        'g' => ['label' => 'Gram (g)', 'one' => 'g', 'many' => 'g', 'step' => '1'],
        'pc' => ['label' => 'Piece (pc)', 'one' => 'pc', 'many' => 'pcs', 'step' => '1'],
        'doz' => ['label' => 'Dozen (12 pcs)', 'one' => 'dozen', 'many' => 'dozen', 'step' => '0.5'],
        'bundle' => ['label' => 'Bundle', 'one' => 'bundle', 'many' => 'bundles', 'step' => '1'],
        'pack' => ['label' => 'Pack', 'one' => 'pack', 'many' => 'packs', 'step' => '1'],
        'tray' => ['label' => 'Tray', 'one' => 'tray', 'many' => 'trays', 'step' => '1'],
        'box' => ['label' => 'Box', 'one' => 'box', 'many' => 'boxes', 'step' => '1'],
        'crate' => ['label' => 'Crate', 'one' => 'crate', 'many' => 'crates', 'step' => '1'],
        'sack' => ['label' => 'Sack', 'one' => 'sack', 'many' => 'sacks', 'step' => '1'],
    ];

    public static function keys(): array
    {
        return array_keys(self::LIST);
    }

    public static function get(?string $unit): array
    {
        return self::LIST[$unit] ?? self::LIST['kg'];
    }

    public static function label(?string $unit): string
    {
        return self::get($unit)['label'];
    }

    public static function one(?string $unit): string
    {
        return self::get($unit)['one'];
    }

    public static function many(?string $unit): string
    {
        return self::get($unit)['many'];
    }

    public static function step(?string $unit): string
    {
        return self::get($unit)['step'];
    }

    /** Smallest allowed amount (same as the step, so whole numbers such as 8 are valid for bundles). */
    public static function min(?string $unit): string
    {
        return self::step($unit);
    }

    /** Whole-number units (pieces, bundles, ...) cannot have decimals. */
    public static function isWhole(?string $unit): bool
    {
        return self::step($unit) === '1';
    }

    public static function format($qty, ?string $unit): string
    {
        $n = rtrim(rtrim(number_format((float) $qty, 2, '.', ''), '0'), '.') ?: '0';

        return $n.' '.(abs((float) $qty - 1) < 0.00001 ? self::one($unit) : self::many($unit));
    }

    /** ['kg' => 2.0, 'pc' => 5.0] becomes "2 kg · 5 pcs". */
    public static function formatTotals(iterable $totals): string
    {
        $parts = [];
        foreach ($totals as $unit => $qty) {
            if ((float) $qty > 0) {
                $parts[] = self::format($qty, (string) $unit);
            }
        }

        return $parts ? implode(' · ', $parts) : '0';
    }
}
