<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\Rule\Action;

use Magento\SalesRule\Model\Rule\Action\Discount\Data;
use Magento\SalesRule\Model\Rule\Action\Discount\DataFactory;
use Magento\SalesRule\Model\Rule\Action\Discount\DiscountInterface;

/**
 * Discount calculation of the free gift action: the rule takes nothing off any line
 *
 * The rule engine still marks a gift rule applied to every line it validates, with all the native checks of websites,
 * customer groups, dates, coupon, conditions and priority; the gifts themselves are added after the totals are
 * collected.
 */
class NoDiscountCalculator implements DiscountInterface
{
    /**
     * @param DataFactory $discountDataFactory Creates the discount of a line
     */
    public function __construct(
        private readonly DataFactory $discountDataFactory
    ) {
    }

    /**
     * Get a discount of nothing for the line
     *
     * @param \Magento\SalesRule\Model\Rule $rule Rule being applied
     * @param \Magento\Quote\Model\Quote\Item\AbstractItem $item Cart line
     * @param float $qty Quantity the rule applies to
     * @return Data Discount with every amount at zero
     */
    public function calculate($rule, $item, $qty)
    {
        return $this->discountDataFactory->create();
    }

    /**
     * Keep the quantity the rule applies to as it is
     *
     * @param float $qty Quantity the rule applies to
     * @param \Magento\SalesRule\Model\Rule $rule Rule being applied
     * @return float
     */
    public function fixQuantity($qty, $rule)
    {
        return $qty;
    }
}
