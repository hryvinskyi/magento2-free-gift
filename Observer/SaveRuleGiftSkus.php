<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Observer;

use Hryvinskyi\FreeGift\Model\GiftSkuListInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\SalesRule\Model\Rule;

/**
 * Saves the gift SKUs a cart price rule carries when the rule is saved
 *
 * The SKUs travel on the rule under the data key `free_gift_skus`, as a text with one SKU per comma or per line, or
 * as a list. A rule saved with that key replaces its gift SKUs, an empty value removing them all; a rule saved without
 * it keeps the SKUs it has.
 */
class SaveRuleGiftSkus implements ObserverInterface
{
    /**
     * @param GiftSkuListInterface $giftSkuList Reads the entered SKUs
     * @param GiftRuleSkusInterface $giftRuleSkus Stores the SKUs of a rule
     */
    public function __construct(
        private readonly GiftSkuListInterface $giftSkuList,
        private readonly GiftRuleSkusInterface $giftRuleSkus
    ) {
    }

    /**
     * Replace the saved rule's gift SKUs with those it carries, when it carries any value for them
     *
     * @param Observer $observer Event of the saved rule
     * @return void
     * @throws CouldNotSaveException When the SKUs cannot be written; the rule's save then fails with them
     */
    public function execute(Observer $observer): void
    {
        $rule = $observer->getEvent()->getData('rule');
        if (!$rule instanceof Rule || !$rule->hasData(GiftRuleSkusInterface::RULE_DATA_KEY)) {
            return;
        }

        $ruleId = $rule->getId();
        if (!is_numeric($ruleId)) {
            return;
        }

        $this->giftRuleSkus->replace((int)$ruleId, $this->giftSkuList->parse($rule->getData(GiftRuleSkusInterface::RULE_DATA_KEY)));
    }
}
