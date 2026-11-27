<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Plugin;

use Hryvinskyi\FreeGift\Model\GiftBuyRequestInterface;
use Hryvinskyi\FreeGift\Model\GiftItemIdentifier;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote;

/**
 * Keeps a past gift that is added to a cart again apart from every other line of its product
 *
 * Every flow that adds an order item or a wish list item to a cart again adds the product with the request stored on
 * that item. The cart compares lines without their stored request, so the request of a past gift, which names its gift
 * rule, would merge into a bought line of the same product, or take one into itself. Such a request, for a product
 * that does not carry the gift mark, gets an option of its own: the line it makes never merges with another one, and
 * the gift reconciliation removes it when the cart's totals are collected, while the bought lines stay as they are.
 * The cart's own gift is added by the reconciliation when the cart earns it.
 */
class KeepPastGiftApart
{
    /**
     * Code of the cart line option that marks a line added from the request of a past gift
     */
    public const OPTION_CODE = 'free_gift_past_rule_id';

    /**
     * @param GiftBuyRequestInterface $giftBuyRequest Reads the gift rule a request names
     */
    public function __construct(
        private readonly GiftBuyRequestInterface $giftBuyRequest
    ) {
    }

    /**
     * Mark the product added from the request of a past gift, so its line stands alone; the arguments are left as
     * they are
     *
     * @param Quote $subject Cart
     * @param Product $product Product to add
     * @param mixed $request Request to add it with: a request object, a quantity or nothing
     * @return null The add's arguments are not changed
     */
    public function beforeAddProduct(Quote $subject, Product $product, mixed $request = null): mixed
    {
        if (!$request instanceof DataObject || $product->getCustomOption(GiftItemIdentifier::OPTION_CODE) !== null) {
            return null;
        }

        $ruleId = $this->giftBuyRequest->ruleIdOfRequest($request);
        if ($ruleId !== null) {
            $product->addCustomOption(self::OPTION_CODE, (string)$ruleId);
        }

        return null;
    }
}
