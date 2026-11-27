<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Domain\ReconciliationPlan;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;

/**
 * Changes a cart's gift lines: applies a reconciliation plan, keeps the gift lines at no charge, or removes one
 * gift line
 */
interface GiftLineWriterInterface
{
    /**
     * Apply a plan to the cart's gift lines
     *
     * A gift that cannot be added, because its product is missing, disabled, outside the cart's website or not
     * salable, is skipped without a message. Nothing the cart reports about such a gift is left on the cart.
     *
     * @param Quote $quote Cart
     * @param ReconciliationPlan $plan Changes to apply
     * @param array<int, Item> $lines Gift lines of the cart, per the line id the plan names them by
     * @return bool Whether the cart's lines changed
     */
    public function apply(Quote $quote, ReconciliationPlan $plan, array $lines): bool;

    /**
     * Set every gift line of the cart back to no charge, touching only a line that carries a price
     *
     * @param Quote $quote Cart
     * @return void
     */
    public function keepGiftLinesFree(Quote $quote): void;

    /**
     * Remove a gift line, or a line that carries a past gift's mark, together with the errors on the cart that no
     * other line carries
     *
     * The removal is the reconciliation's own, never the shopper's.
     *
     * @param Quote $quote Cart
     * @param Item $line Gift line of the cart, or a line that carries a past gift's mark
     * @return void
     */
    public function remove(Quote $quote, Item $line): void;
}
