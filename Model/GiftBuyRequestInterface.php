<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Reads the past gift's rule named in a request to add a product, or in the request a cart line was added with
 *
 * A gift line is added with a request that carries a past gift's mark, and an order item or a wish list entry keeps
 * that request. Such a request is refused when it is added to a cart again; a line that carries it anyway is no gift
 * line and leaves the cart.
 */
interface GiftBuyRequestInterface
{
    /**
     * Get the id of the gift rule the line's request names as a past gift
     *
     * @param AbstractItem $item Cart line
     * @return int|null The rule id, or null when the request names none or names anything but a positive whole number
     */
    public function ruleIdOf(AbstractItem $item): ?int;

    /**
     * Get the id of the gift rule a request to add a product names as a past gift, such as the stored request of an
     * order item that a reorder adds again
     *
     * @param DataObject $request Request to add a product to a cart
     * @return int|null The rule id, or null when the request names none or names anything but a positive whole number
     */
    public function ruleIdOfRequest(DataObject $request): ?int;
}
