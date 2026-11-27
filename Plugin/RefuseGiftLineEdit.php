<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Plugin;

use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;

/**
 * Refuses to edit a gift line into another line
 *
 * Editing a line's options builds a new line from the edited request and removes the old one. For a gift line the new
 * line would carry no gift mark, so it would be charged, and the removal would count as a gift the shopper declined.
 * The edit is refused before anything changes, and the cart's own flows show the refusal as an error.
 */
class RefuseGiftLineEdit
{
    /**
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells gift lines from bought lines
     */
    public function __construct(
        private readonly GiftItemIdentifierInterface $giftItemIdentifier
    ) {
    }

    /**
     * Refuse the edit when the line to edit is a gift line; the edit's request and parameters are left as they are
     *
     * @param Quote $subject Cart
     * @param mixed $itemId Id of the line to edit
     * @return null The edit's arguments are not changed
     * @throws LocalizedException When the line is a gift line
     */
    public function beforeUpdateItem(Quote $subject, mixed $itemId): mixed
    {
        $line = is_numeric($itemId) ? $subject->getItemById((int)$itemId) : false;
        if ($line instanceof Item && $this->giftItemIdentifier->isGift($line)) {
            throw new LocalizedException(__('The free gift cannot be changed.'));
        }

        return null;
    }
}
