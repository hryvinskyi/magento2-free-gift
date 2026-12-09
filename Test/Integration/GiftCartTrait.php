<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGift\Model\GiftsAddedInRequestInterface;
use Hryvinskyi\FreeGift\Model\SalableGiftProductInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Framework\DataObject;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\QuoteFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\SalesRule\Model\Validator;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Cart steps the gift tests share: the shopper's own actions on a cart, a fresh read of what the database holds, and
 * the start of a later request
 */
trait GiftCartTrait
{
    /**
     * Get the id of an object a data fixture created
     *
     * @param string $name Fixture name
     * @return int
     */
    private function fixtureId(string $name): int
    {
        $id = $this->object(AbstractModel::class, DataFixtureStorageManager::getStorage()->get($name))->getId();
        if (!is_numeric($id)) {
            throw new \LogicException(sprintf('The fixture %s has no id.', $name));
        }

        return (int)$id;
    }

    /**
     * Get a value of an object a data fixture created
     *
     * @param string $name Fixture name
     * @param string $key Data key
     * @return string
     */
    private function fixtureValue(string $name, string $key): string
    {
        $value = $this->object(DataObject::class, DataFixtureStorageManager::getStorage()->get($name))->getData($key);
        if (!is_scalar($value)) {
            throw new \LogicException(sprintf('The fixture %s has no %s.', $name, $key));
        }

        return (string)$value;
    }

    /**
     * Get the cart repository the storefront and the web API use
     *
     * @return CartRepositoryInterface
     */
    private function cartRepository(): CartRepositoryInterface
    {
        return $this->object(
            CartRepositoryInterface::class,
            Bootstrap::getObjectManager()->get(CartRepositoryInterface::class)
        );
    }

    /**
     * Load a cart through the repository, as a storefront action does before it changes the cart
     *
     * @param int $cartId Cart id
     * @return Quote
     */
    private function activeCart(int $cartId): Quote
    {
        return $this->object(Quote::class, $this->cartRepository()->get($cartId));
    }

    /**
     * Load a cart into a new object, so it holds exactly what the database holds
     *
     * @param int $cartId Cart id
     * @return Quote
     */
    private function storedCart(int $cartId): Quote
    {
        $quote = $this->object(
            QuoteFactory::class,
            Bootstrap::getObjectManager()->get(QuoteFactory::class)
        )->create();
        $quote->load($cartId);

        return $quote;
    }

    /**
     * Set the quantity of a cart line and save the cart, as the shopper's cart update does
     *
     * @param Quote $quote Cart loaded through the repository
     * @param Item $line Line of that cart
     * @param float $qty New quantity
     * @return void
     */
    private function updateQty(Quote $quote, Item $line, float $qty): void
    {
        $line->setQty($qty);
        $this->cartRepository()->save($quote);
    }

    /**
     * Get the gift lines of a cart
     *
     * @param Quote $quote Cart
     * @return list<Item>
     */
    private function giftLines(Quote $quote): array
    {
        return array_values(array_filter(
            $this->visibleLines($quote),
            fn (Item $line): bool => $this->giftItemIdentifier()->isGift($line)
        ));
    }

    /**
     * Get the lines of a cart the shopper bought
     *
     * @param Quote $quote Cart
     * @return list<Item>
     */
    private function boughtLines(Quote $quote): array
    {
        return array_values(array_filter(
            $this->visibleLines($quote),
            fn (Item $line): bool => !$this->giftItemIdentifier()->isGift($line)
        ));
    }

    /**
     * Get the one gift line of a cart
     *
     * @param Quote $quote Cart
     * @return Item
     */
    private function onlyGiftLine(Quote $quote): Item
    {
        $lines = $this->giftLines($quote);
        self::assertCount(1, $lines, 'The cart holds exactly one gift line.');

        return $lines[0];
    }

    /**
     * Get the one bought line of a cart
     *
     * @param Quote $quote Cart
     * @return Item
     */
    private function onlyBoughtLine(Quote $quote): Item
    {
        $lines = $this->boughtLines($quote);
        self::assertCount(1, $lines, 'The cart holds exactly one bought line.');

        return $lines[0];
    }

    /**
     * Place the order of a cart with the payment and the delivery the cart carries
     *
     * @param int $cartId Cart id
     * @return OrderInterface
     */
    private function placeOrder(int $cartId): OrderInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        $orderId = $this->object(CartManagementInterface::class, $objectManager->get(CartManagementInterface::class))
            ->placeOrder($cartId);

        return $this->object(OrderRepositoryInterface::class, $objectManager->get(OrderRepositoryInterface::class))
            ->get((int)$orderId);
    }

    /**
     * Start what a later request would start with: the sales rules read afresh, no gift remembered as unsellable and
     * no gift remembered as given
     *
     * The shared sales rule validator keeps the rules it read for an address for the rest of the request, so a rule
     * activated after a collection is seen only by a later request; a gift found unsellable is not asked about again
     * in the same request either, and a gift already given to a cart is not given again.
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->object(Validator::class, $objectManager->get(Validator::class))->_resetState();
        $this->object(ResetAfterRequestInterface::class, $objectManager->get(SalableGiftProductInterface::class))
            ->_resetState();
        $this->object(ResetAfterRequestInterface::class, $objectManager->get(GiftsAddedInRequestInterface::class))
            ->_resetState();
    }

    /**
     * Read an amount as a float
     *
     * @param mixed $amount Amount as stored
     * @return float|null
     */
    private function amount(mixed $amount): ?float
    {
        return is_numeric($amount) ? round((float)$amount, 2) : null;
    }

    /**
     * Get the visible lines of a cart
     *
     * @param Quote $quote Cart
     * @return list<Item>
     */
    private function visibleLines(Quote $quote): array
    {
        $lines = [];
        foreach ($quote->getAllVisibleItems() as $line) {
            $lines[] = $this->object(Item::class, $line);
        }

        return $lines;
    }

    /**
     * Get the service that tells gift lines from bought lines
     *
     * @return GiftItemIdentifierInterface
     */
    private function giftItemIdentifier(): GiftItemIdentifierInterface
    {
        return $this->object(
            GiftItemIdentifierInterface::class,
            Bootstrap::getObjectManager()->get(GiftItemIdentifierInterface::class)
        );
    }

    /**
     * Check that an object the container or a fixture gave is of the requested type
     *
     * @template T of object
     * @param class-string<T> $type Interface or class requested
     * @param mixed $object Object given
     * @return T
     */
    private function object(string $type, mixed $object): object
    {
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('Expected a %s.', $type));
        }

        return $object;
    }
}
