<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote;

/**
 * Gives the product of a gift that a cart can be given
 */
interface SalableGiftProductInterface
{
    /**
     * Get a fresh instance of a gift product for the cart's store, when it can be sold in the cart's website
     *
     * The instance is the caller's own: an option set on it reaches no other product object of the request.
     *
     * @param Quote $quote Cart
     * @param string $sku Gift SKU
     * @return Product|null The product, or null when it is missing, disabled, outside the website or not salable
     */
    public function forCart(Quote $quote, string $sku): ?Product;
}
