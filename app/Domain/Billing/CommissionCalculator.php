<?php

namespace App\Domain\Billing;

/** Seul endroit où se calculent la commission (pourcentage hors taxe) et la TVA qui s'y applique. */
class CommissionCalculator
{
    public static function commission(float $base, float $pct): float
    {
        return round($base * $pct / 100, 2);
    }

    /** @return array{subtotal_ht: float, vat_mode: string, vat_rate: ?float, vat_amount: float, total_ttc: float} */
    public static function totals(float $subtotal, string $mode, ?float $rate): array
    {
        $ht = round($subtotal, 2);
        $vat = 0.0;
        $ttc = $subtotal;
        if ($mode === 'ht_plus_vat' && $rate !== null) {
            $vat = round($subtotal * $rate / 100, 2);
            $ttc = round($subtotal + $vat, 2);
        } elseif ($mode === 'ttc_included' && $rate !== null) {
            $ht = round($subtotal / (1 + $rate / 100), 2);
            $vat = round($subtotal - $ht, 2);
        }

        return ['subtotal_ht' => $ht, 'vat_mode' => $mode, 'vat_rate' => $rate, 'vat_amount' => $vat, 'total_ttc' => $ttc];
    }
}
