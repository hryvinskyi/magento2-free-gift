<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Observer;

use Hryvinskyi\FreeGift\Api\QuoteGiftStateWriterInterface;
use Hryvinskyi\FreeGift\Model\ReconciliationGuardInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Remembers on the cart that the shopper declined a gift when a gift line is removed from it
 *
 * Every removal of a saved cart line reaches this point: the storefront cart's delete and its update to quantity 0,
 * the mini cart, the web APIs and the admin order form. A gift line the gift reconciliation removes itself, because
 * the cart no longer earns it or can no longer hold it, is not a decline.
 */
class RememberDeclinedGift implements ObserverInterface
{
    /**
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells gift lines from bought lines
     * @param ReconciliationGuardInterface $guard Knows when the reconciliation is removing gift lines
     * @param QuoteGiftStateWriterInterface $giftStateWriter Records the declined gift on the cart
     */
    public function __construct(
        private readonly GiftItemIdentifierInterface $giftItemIdentifier,
        private readonly ReconciliationGuardInterface $guard,
        private readonly QuoteGiftStateWriterInterface $giftStateWriter
    ) {
    }

    /**
     * Record the gift rule of a removed gift line as declined, unless the reconciliation removed the line
     *
     * @param Observer $observer Event of the removed cart line
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $item = $observer->getEvent()->getData('quote_item');
        if (!$item instanceof AbstractItem || $this->guard->isRemovingLines()) {
            return;
        }

        $ruleId = $this->giftItemIdentifier->ruleIdOf($item);
        if ($ruleId === null) {
            return;
        }

        $this->giftStateWriter->decline($item->getQuote(), $ruleId);
    }
}
