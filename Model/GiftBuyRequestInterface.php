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
 * Reads the gift rule named in the request a cart line was added with
 *
 * A gift line is added with a request that names its gift rule, and an order item keeps that request. A line added
 * again from such a request, by a reorder or from a wish list, still names the rule even though it is no gift line.
 */
interface GiftBuyRequestInterface
{
    /**
     * Get the id of the gift rule the line's request names
     *
     * @param AbstractItem $item Cart line
     * @return int|null The rule id, or null when the request names none or names anything but a positive whole number
     */
    public function ruleIdOf(AbstractItem $item): ?int;

    /**
     * Get the id of the gift rule a request to add a product names, such as the stored request of an order item that
     * a reorder adds again
     *
     * @param DataObject $request Request to add a product to a cart
     * @return int|null The rule id, or null when the request names none or names anything but a positive whole number
     */
    public function ruleIdOfRequest(DataObject $request): ?int;
}
