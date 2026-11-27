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
 * Keeps a cart's gift lines and its totals in step after its totals were collected
 */
interface TotalsReconciliationInterface
{
    /**
     * Prepare a cart whose totals are about to be collected: when the cart may hold gift lines, every gift line is set
     * back to no charge, so the collection never counts a price on one
     *
     * @param Quote $quote Cart whose totals are about to be collected
     * @return void
     */
    public function beforeCollect(Quote $quote): void;

    /**
     * Reconcile the gift lines of a cart whose totals were just collected; when they change, collect the totals once
     * more and keep the change
     *
     * @param Quote $quote Cart whose totals were just collected
     * @return void
     */
    public function afterCollect(Quote $quote): void;
}
