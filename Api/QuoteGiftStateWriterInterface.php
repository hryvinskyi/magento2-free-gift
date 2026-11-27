<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Api;

use Magento\Quote\Api\Data\CartInterface;

/**
 * Writes the gift state onto a cart: the amount spent towards each gift rule and the gift rules the shopper declined
 *
 * Writing only changes the cart's data; the cart is saved by the flow that holds it. Writing the state the cart
 * already carries leaves the cart unchanged.
 */
interface QuoteGiftStateWriterInterface
{
    /**
     * Replace the gift state of a cart
     *
     * An empty spent map with no declined rule clears the stored state.
     *
     * @param CartInterface $quote Cart
     * @param array<int, int> $spent Spent amount per gift rule id, in minor units of the base currency
     * @param list<int> $declined Ids of the gift rules the shopper declined
     * @return void
     */
    public function write(CartInterface $quote, array $spent, array $declined): void;

    /**
     * Record that the shopper declined the gift of a rule, keeping the rest of the state
     *
     * @param CartInterface $quote Cart
     * @param int $ruleId Gift rule id
     * @return void
     */
    public function decline(CartInterface $quote, int $ruleId): void;
}
