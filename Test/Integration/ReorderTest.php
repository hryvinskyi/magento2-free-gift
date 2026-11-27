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
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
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
 * A reorder never charges a past gift: the order's gift item comes back to the new cart as a line of the gift product
 * that the cart would charge for, and that line leaves; the cart then holds the gift line it earns, at no charge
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
        $newCartId = $this->object(Reorder::class, Bootstrap::getObjectManager()->get(Reorder::class))
            ->execute((string)$order->getIncrementId(), (string)$order->getStoreId())
            ->getCart()
            ->getId();

        $giftProductLines = array_values(array_filter(
            $this->visibleLines($this->storedCart((int)$newCartId)),
            static fn (Item $line): bool => $line->getSku() === $giftSku
        ));
        self::assertCount(1, $giftProductLines, 'The new cart holds one line of the gift product.');
        self::assertTrue($this->giftItemIdentifier()->isGift($giftProductLines[0]), 'That line is a gift line.');
        self::assertSame(0.0, $this->amount($giftProductLines[0]->getPrice()));
    }
}
