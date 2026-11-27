<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

/**
 * How the amount a cart spent towards a gift rule is counted on a website
 */
interface SpentSettingsInterface
{
    /**
     * Check whether the spent amount counts the line totals with tax
     *
     * @param int $websiteId Website of the cart
     * @return bool True for the totals with tax, false for the totals without it
     */
    public function includesTax(int $websiteId): bool;

    /**
     * Check whether the discounts on the lines are taken off the spent amount
     *
     * @param int $websiteId Website of the cart
     * @return bool
     */
    public function subtractsDiscount(int $websiteId): bool;
}
