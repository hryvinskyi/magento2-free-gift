<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Quote\Model\Quote;

/**
 * Brings a cart's gift lines in line with the gifts its collected totals earn
 */
interface GiftReconcilerInterface
{
    /**
     * Check whether the cart may hold gift lines at all; a cart shipped to several addresses, or of a store view where
     * free gifts are off, holds none
     *
     * @param Quote $quote Cart
     * @return bool
     */
    public function acceptsGiftLines(Quote $quote): bool;

    /**
     * Reconcile the gift lines of a cart whose totals were just collected, and store its gift state
     *
     * @param Quote $quote Cart whose totals were collected
     * @return bool Whether the cart's lines changed, so its totals no longer hold
     */
    public function reconcile(Quote $quote): bool;
}
