<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * How many gifts a cart earns from the amount it spent towards a gift rule
 *
 * A rule gives its gifts for every whole step of spending, up to the rule's maximum. Amounts are compared as whole
 * minor units (pence), so a spent amount summed from floats never falls short of a step by a rounding error. The step
 * itself is a whole amount, since the rule stores it as a whole number.
 */
class GiftEntitlement
{
    /**
     * Count the gifts earned for a spent amount
     *
     * A rule without a step, a spent amount of zero or less, and fewer than one gift per step all earn nothing. Only
     * whole gifts per step count. A maximum above zero caps the result; no maximum, or one of zero or less, is no cap.
     *
     * @param int $spentMinor Amount spent towards the rule, in minor units
     * @param int $stepMinor Amount to spend for every step, in minor units
     * @param float $giftsPerStep Gifts given for every step
     * @param float|null $maxGifts Most gifts the rule gives, or null for no cap
     * @return int Gifts earned, never negative
     */
    public function giftsEarned(int $spentMinor, int $stepMinor, float $giftsPerStep, ?float $maxGifts): int
    {
        if ($stepMinor <= 0 || $spentMinor <= 0 || $giftsPerStep < 1) {
            return 0;
        }

        $earned = intdiv($spentMinor, $stepMinor) * (int) floor($giftsPerStep);
        if ($maxGifts === null || $maxGifts <= 0) {
            return $earned;
        }

        return min($earned, (int) floor($maxGifts));
    }

    /**
     * Convert an amount of money to whole minor units, rounded to the nearest one
     *
     * @param float $amount Amount in major units
     * @return int Amount in minor units
     */
    public function toMinor(float $amount): int
    {
        return (int) round($amount * 100);
    }

    /**
     * Check whether a spend per step is one a gift rule may carry: a whole amount
     *
     * A step of zero or less gives nothing whatever it holds, so only a step above zero must be whole.
     *
     * @param float $step Spend per step in major units
     * @return bool
     */
    public function isWholeStep(float $step): bool
    {
        return $step <= 0 || floor($step) === $step;
    }
}
