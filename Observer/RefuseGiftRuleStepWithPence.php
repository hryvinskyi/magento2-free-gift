<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Observer;

use Hryvinskyi\FreeGift\Domain\GiftEntitlement;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\SalesRule\Model\Rule;

/**
 * Refuses to save a gift rule whose spend per step holds pence
 *
 * The cart price rule table stores the step as a whole number, so a step of 49.99 would be saved as 49 and carts would
 * earn the gift a pound early. The save is refused instead; a rule of any other action saves as it always did.
 */
class RefuseGiftRuleStepWithPence implements ObserverInterface
{
    /**
     * @param GiftEntitlement $giftEntitlement Knows which steps a gift rule may carry
     */
    public function __construct(
        private readonly GiftEntitlement $giftEntitlement
    ) {
    }

    /**
     * Refuse the save of a gift rule whose step is not a whole amount
     *
     * @param Observer $observer Event of the rule about to be saved
     * @return void
     * @throws LocalizedException When the rule is a gift rule and its step holds pence
     */
    public function execute(Observer $observer): void
    {
        $rule = $observer->getEvent()->getData('rule');
        if (!$rule instanceof Rule || $rule->getData('simple_action') !== GiftRuleActionInterface::CODE) {
            return;
        }

        $step = $rule->getData('discount_step');
        if (is_numeric($step) && !$this->giftEntitlement->isWholeStep((float)$step)) {
            throw new LocalizedException(__(
                'Discount Qty Step (Buy X) is the amount to spend per step and must be a whole amount'
                . ' for a free gift rule.'
            ));
        }
    }
}
