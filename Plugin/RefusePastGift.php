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
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

/**
 * Refuses to add a past gift to a cart
 *
 * An order item and a wish list entry keep the request their product was added with, and the request of a gift line
 * carries a past gift's mark. A reorder or a move from the wish list would add such a request as a line the shopper
 * pays for, or merge it into a bought line of the same product. The add is refused before the cart changes, with a
 * message that names the product: a reorder reports it for that item and goes on with the others, and the wish list
 * keeps its entry. The cart's own gift comes from the gift reconciliation when the cart earns it, and that add, whose
 * product carries the gift line's option, passes.
 *
 * A flow that adds several requests in a row deletes, after an add is refused, the cart line that stands for the
 * refused product, and for a simple product that is a bought line of it. The refused product is kept from standing
 * for any line, so a bought line of the same product stays.
 */
class RefusePastGift
{
    /**
     * Data key that marks a product whose add was refused as a past gift
     */
    private const REFUSED = 'free_gift_refused_past_gift';

    /**
     * @param GiftBuyRequestInterface $giftBuyRequest Finds a past gift's mark in a request
     */
    public function __construct(
        private readonly GiftBuyRequestInterface $giftBuyRequest
    ) {
    }

    /**
     * Refuse the add when its request carries a past gift's mark; the arguments are left as they are
     *
     * @param Quote $subject Cart
     * @param Product $product Product to add
     * @param mixed $request Request to add it with: a request object, a quantity or nothing
     * @return null The add's arguments are not changed
     * @throws LocalizedException When the request carries a past gift's mark
     */
    public function beforeAddProduct(Quote $subject, Product $product, mixed $request = null): mixed
    {
        if (!$request instanceof DataObject
            || $product->getCustomOption(GiftItemIdentifier::OPTION_CODE) !== null
            || $this->giftBuyRequest->ruleIdOfRequest($request) === null
        ) {
            return null;
        }

        $product->setData(self::REFUSED, true);

        throw new LocalizedException(__(
            '%1 was a free gift of an earlier order. The cart adds its free gift again when it earns one.',
            $product->getName()
        ));
    }

    /**
     * Find no line for a product whose add was refused as a past gift
     *
     * @param Quote $subject Cart
     * @param mixed $result The line that stands for the product, or false
     * @param mixed $product Product to find a line for
     * @return mixed False for a refused past gift, the cart's own answer for any other product
     */
    public function afterGetItemByProduct(Quote $subject, mixed $result, mixed $product): mixed
    {
        return $product instanceof Product && $product->getData(self::REFUSED) === true ? false : $result;
    }
}
