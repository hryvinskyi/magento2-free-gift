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
 * The gift rules of a cart address after its totals were collected, and whether the rule engine applied each
 */
interface AppliedGiftRulesInterface
{
    /**
     * Get the active gift rules that are valid for the address's website, customer group and coupon
     *
     * Call it after the address's totals were collected: the rules come from what that collection already read.
     *
     * @param Address $address Cart address whose totals were collected
     * @return list<Rule> Rules in the order the rule engine applies them; none for an address without lines
     */
    public function forAddress(Address $address): array;

    /**
     * Check whether the latest totals collection applied the rule to at least one line of the address
     *
     * @param Rule $rule Gift rule
     * @param Address $address Cart address whose totals were collected
     * @return bool
     */
    public function isApplied(Rule $rule, Address $address): bool;
}
