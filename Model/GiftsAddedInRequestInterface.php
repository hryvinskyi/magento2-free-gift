<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

/**
 * Remembers which gifts a cart was given during this request
 *
 * Two objects can hold one cart in a single request, and each knows only the lines it read. The platform hands the
 * second object the lines the cart had before the first object added a gift, so both plan the same addition and the
 * cart ends with two lines of one gift. This memory spans the objects: it is kept for the cart's id, and the second
 * object leaves the gift to the first.
 */
interface GiftsAddedInRequestInterface
{
    /**
     * Record that the cart was given a gift
     *
     * @param int $cartId Cart id
     * @param int $ruleId Id of the gift rule the gift belongs to
     * @param string $sku SKU of the gift product
     * @return void
     */
    public function remember(int $cartId, int $ruleId, string $sku): void;

    /**
     * Check whether the cart was given the gift earlier in this request
     *
     * @param int $cartId Cart id
     * @param int $ruleId Id of the gift rule the gift belongs to
     * @param string $sku SKU of the gift product
     * @return bool
     */
    public function has(int $cartId, int $ruleId, string $sku): bool;
}
