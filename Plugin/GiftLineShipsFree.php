<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Plugin;

use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\OfflineShipping\Model\SalesRule\Calculator;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\FreeShippingInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Ships a gift line free
 *
 * The free shipping check clears each line's free shipping flag on every totals collection, before the carriers read
 * it, so the flag is set right after each line is checked; the check of the whole address then counts the gift line
 * among the lines that ship free. Once a rule frees the whole address, the address check stops checking the lines
 * that follow, so every gift line of the address is flagged again when that check ends.
 */
class GiftLineShipsFree
{
    /**
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells gift lines from bought lines
     */
    public function __construct(
        private readonly GiftItemIdentifierInterface $giftItemIdentifier
    ) {
    }

    /**
     * Mark a gift line as shipping free once the free shipping check of that line has run
     *
     * @param Calculator $subject Free shipping check of a line
     * @param mixed $result What the check returned
     * @param AbstractItem $item Line checked
     * @return mixed What the check returned
     */
    public function afterProcessFreeShipping(Calculator $subject, mixed $result, AbstractItem $item): mixed
    {
        $this->shipFreeIfGift($item);

        return $result;
    }

    /**
     * Mark every gift line of an address as shipping free once the free shipping check of the address has run
     *
     * @param FreeShippingInterface $subject Free shipping check of an address
     * @param mixed $result Whether the whole address ships free
     * @param Quote $quote Cart
     * @param array<mixed> $items Lines of the address
     * @return mixed Whether the whole address ships free
     */
    public function afterIsFreeShipping(FreeShippingInterface $subject, mixed $result, Quote $quote, array $items): mixed
    {
        foreach ($items as $item) {
            if ($item instanceof AbstractItem) {
                $this->shipFreeIfGift($item);
            }
        }

        return $result;
    }

    /**
     * Flag a line as shipping free when it is a gift line
     *
     * @param AbstractItem $item Cart line
     * @return void
     */
    private function shipFreeIfGift(AbstractItem $item): void
    {
        if ($this->giftItemIdentifier->isGift($item)) {
            $item->setData('free_shipping', true);
        }
    }
}
