<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Observer;

use Hryvinskyi\FreeGift\Api\QuoteGiftStateWriterInterface;
use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Api\Data\CartInterface;

/**
 * Carries the gifts a shopper declined in one cart over to the cart it merges into, as the guest cart does at login
 *
 * A merge copies the lines of the merged cart and none of its gift state, so without this a gift the guest removed
 * would be added again to the customer's cart. The declined gifts of both carts are kept.
 */
class KeepDeclinesOnMerge implements ObserverInterface
{
    /**
     * @param QuoteGiftStateInterface $giftState Reads the declined gifts of the merged cart
     * @param QuoteGiftStateWriterInterface $giftStateWriter Records them on the cart merged into
     */
    public function __construct(
        private readonly QuoteGiftStateInterface $giftState,
        private readonly QuoteGiftStateWriterInterface $giftStateWriter
    ) {
    }

    /**
     * Record every gift rule declined in the merged cart as declined in the cart it merged into
     *
     * @param Observer $observer Event of the merge, with the cart merged into and the merged cart
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $target = $event->getData('quote');
        $source = $event->getData('source');
        if (!$target instanceof CartInterface || !$source instanceof CartInterface) {
            return;
        }

        foreach ($this->giftState->declinedRuleIds($source) as $ruleId) {
            $this->giftStateWriter->decline($target, $ruleId);
        }
    }
}
