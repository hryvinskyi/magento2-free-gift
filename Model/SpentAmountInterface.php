<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Quote\Model\Quote\Address;
use Magento\SalesRule\Model\Rule;

/**
 * The amount a cart address spent towards a gift rule
 */
interface SpentAmountInterface
{
    /**
     * Get the amount the address's lines spent towards the rule, as its totals were last collected
     *
     * The lines counted are those the rule's actions accept, leaving out gift lines, lines that carry a past gift's
     * mark, and the lines inside a bundle.
     * Each counts its row total, with or without tax as the website counts it, less its discount when the website
     * takes discounts off.
     *
     * @param Rule $rule Gift rule
     * @param Address $address Cart address whose totals were collected
     * @return int Amount in minor units of the base currency
     */
    public function of(Rule $rule, Address $address): int;
}
