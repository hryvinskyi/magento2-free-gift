<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\AdminOrder\Create;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Reorder\Data\Error;
use Magento\Sales\Model\Reorder\Reorder;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A reorder never charges a past gift: the order's gift item is refused as the reorder adds it, the refusal is reported
 * for that item, and the reorder goes on with the other items; the new cart holds the gift line it earns, at no charge
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(ProductFixture::class, ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']], 'gift'),
    DataFixture(ProductFixture::class, ['price' => 70, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
    DataFixture(
        RuleFixture::class,
        [
            'simple_action' => GiftRuleActionInterface::CODE,
            'discount_amount' => 1,
            'discount_step' => 70,
            'stop_rules_processing' => 0,
            'free_gift_skus' => '$gift.sku$',
        ],
        'gift_rule'
    ),
    DataFixture(CustomerFixture::class, as: 'customer'),
    DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order')
]
class ReorderTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testAReorderedGiftComesBackOnlyAsTheGiftLineTheNewCartEarns(): void
    {
        $giftSku = $this->fixtureValue('gift', 'sku');
        $order = $this->object(OrderInterface::class, DataFixtureStorageManager::getStorage()->get('order'));
        $orderedGifts = array_filter(
            $order->getItems(),
            static fn (OrderItemInterface $item): bool => $item->getSku() === $giftSku
        );
        self::assertCount(1, $orderedGifts, 'The order holds the gift item.');

        $this->nextRequest();
        $reordered = $this->object(Reorder::class, Bootstrap::getObjectManager()->get(Reorder::class))
            ->execute((string)$order->getIncrementId(), (string)$order->getStoreId());
        $newCartId = $reordered->getCart()->getId();

        $errors = array_map(static fn (Error $error): string => $error->getMessage(), $reordered->getErrors());
        self::assertCount(1, $errors, 'The reorder reports the past gift and nothing else.');
        self::assertStringContainsString($this->refusal(), $errors[0]);

        $giftProductLines = array_values(array_filter(
            $this->visibleLines($this->storedCart((int)$newCartId)),
            static fn (Item $line): bool => $line->getSku() === $giftSku
        ));
        self::assertCount(1, $giftProductLines, 'The new cart holds one line of the gift product.');
        self::assertTrue($this->giftItemIdentifier()->isGift($giftProductLines[0]), 'That line is a gift line.');
        self::assertSame(0.0, $this->amount($giftProductLines[0]->getPrice()));
    }

    /**
     * @return void
     */
    #[AppArea('adminhtml')]
    public function testAnAdminReorderGoesOnWithoutThePastGiftAndShowsWhy(): void
    {
        $order = $this->object(Order::class, DataFixtureStorageManager::getStorage()->get('order'));
        $objectManager = Bootstrap::getObjectManager();
        $messages = $this->object(ManagerInterface::class, $objectManager->get(ManagerInterface::class));
        $this->nextRequest();

        $order->setData('reordered', true);
        $newCartId = $this->object(Create::class, $objectManager->create(Create::class))
            ->initFromOrder($order)
            ->getQuote()
            ->getId();
        self::assertIsNumeric($newCartId);

        self::assertSame(
            [$this->fixtureValue('product', 'sku')],
            array_map(
                static fn (Item $line): string => (string)$line->getSku(),
                $this->boughtLines($this->storedCart((int)$newCartId))
            ),
            'The new cart holds the bought item and no other line the shopper would pay for.'
        );
        $errors = array_map(
            static fn (MessageInterface $message): string => (string)$message->getText(),
            $messages->getMessages()->getItemsByType(MessageInterface::TYPE_ERROR)
        );
        self::assertSame([$this->refusal()], $errors);
    }

    /**
     * Get the sentence that refuses the order's gift item
     *
     * @return string
     */
    private function refusal(): string
    {
        return (string)__(
            '%1 was a free gift of an earlier order. The cart adds its free gift again when it earns one.',
            $this->fixtureValue('gift', 'name')
        );
    }
}
