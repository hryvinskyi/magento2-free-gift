<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Magento\Checkout\Model\Cart;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote\Item;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * The shopper's cart as a later storefront request finds it: the cart read afresh from the database into the
 * checkout session, and changed through the storefront's cart model
 *
 * Used beside GiftCartTrait, whose start of a later request it extends.
 */
trait StorefrontCartTrait
{
    /**
     * Start a later storefront request on a cart and get the cart model the storefront's cart actions use
     *
     * Nothing kept from the earlier steps is reused: the sales rules are read afresh, the cart repository and the
     * checkout session forget the cart objects they hold, and the session points at the given cart.
     *
     * @param int $cartId Cart id
     * @return Cart
     */
    private function storefrontCart(int $cartId): Cart
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->nextRequest();
        $this->object(
            ResetAfterRequestInterface::class,
            $objectManager->get(CartRepositoryInterface::class)
        )->_resetState();
        $session = $this->checkoutSession();
        $session->_resetState();
        $session->setQuoteId($cartId);

        return $this->object(Cart::class, $objectManager->create(Cart::class));
    }

    /**
     * Get the id of a saved cart line
     *
     * @param Item $line Cart line
     * @return int
     */
    private function lineId(Item $line): int
    {
        $id = $line->getId();
        if (!is_numeric($id)) {
            throw new \LogicException('The cart line is not saved.');
        }

        return (int)$id;
    }

    /**
     * Get the checkout session the storefront keeps the shopper's cart in
     *
     * @return CheckoutSession
     */
    private function checkoutSession(): CheckoutSession
    {
        return $this->object(
            CheckoutSession::class,
            Bootstrap::getObjectManager()->get(CheckoutSession::class)
        );
    }
}
