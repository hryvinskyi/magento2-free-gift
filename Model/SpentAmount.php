<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Domain\GiftEntitlement;
use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Rule\Model\Condition\Combine;
use Magento\SalesRule\Model\Rule;

/**
 * Sums the base row totals of the lines a gift rule accepts into the amount spent towards it
 *
 * Every line of the address is offered to the rule's actions, the children of a configurable product included: such
 * a child carries no row total of its own, its parent does. The children of a bundle are left out, since the bundle
 * line carries their total. A gift line counts nothing, and neither does a line added again from a past gift by a
 * reorder or from a wish list: a gift is never earned on a line that was a gift. Each line's amount is turned into
 * whole minor units before it is added, so the sum holds no float rounding.
 */
class SpentAmount implements SpentAmountInterface
{
    /**
     * @param SpentSettingsInterface $settings How the website counts the spent amount
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells gift lines from bought lines
     * @param GiftBuyRequestInterface $giftBuyRequest Tells a line added again from a past gift
     * @param GiftEntitlement $giftEntitlement Turns money into minor units
     */
    public function __construct(
        private readonly SpentSettingsInterface $settings,
        private readonly GiftItemIdentifierInterface $giftItemIdentifier,
        private readonly GiftBuyRequestInterface $giftBuyRequest,
        private readonly GiftEntitlement $giftEntitlement
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(Rule $rule, Address $address): int
    {
        $websiteId = $this->websiteIdOf($address);
        $rowTotalKey = $this->settings->includesTax($websiteId) ? 'base_row_total_incl_tax' : 'base_row_total';
        $subtractDiscount = $this->settings->subtractsDiscount($websiteId);

        $spent = 0;
        foreach ($address->getAllItems() as $item) {
            if ($this->isCounted($rule, $item)) {
                $amount = $this->amountOf($item, $rowTotalKey);
                if ($subtractDiscount) {
                    $amount -= $this->amountOf($item, 'base_discount_amount');
                }
                $spent += $this->giftEntitlement->toMinor($amount);
            }
        }

        return $spent;
    }

    /**
     * Check whether a line counts towards the rule: a bought line outside a bundle that the rule's actions accept, and
     * that was never a gift
     *
     * @param Rule $rule Gift rule
     * @param AbstractItem $item Line of the address
     * @return bool
     */
    private function isCounted(Rule $rule, AbstractItem $item): bool
    {
        if ($item->getParentItem()?->getData('product_type') === Type::TYPE_BUNDLE) {
            return false;
        }
        if ($this->giftItemIdentifier->isGift($item) || $this->giftBuyRequest->ruleIdOf($item) !== null) {
            return false;
        }

        $actions = $rule->getActions();

        return $actions instanceof Combine && $actions->validate($item);
    }

    /**
     * Read an amount of the line, zero when the line carries none
     *
     * @param AbstractItem $item Line of the address
     * @param string $key Data key of the amount
     * @return float
     */
    private function amountOf(AbstractItem $item, string $key): float
    {
        $amount = $item->getData($key);

        return is_numeric($amount) ? (float)$amount : 0.0;
    }

    /**
     * Get the website of the address's cart
     *
     * @param Address $address Cart address
     * @return int
     */
    private function websiteIdOf(Address $address): int
    {
        $websiteId = $address->getQuote()->getStore()->getWebsiteId();

        return is_numeric($websiteId) ? (int)$websiteId : 0;
    }
}
