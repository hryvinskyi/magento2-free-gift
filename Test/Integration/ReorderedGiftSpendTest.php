<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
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
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A gift is never earned on a line that was a gift: a past gift a reorder adds back counts nothing towards the amount
 * spent. The order was placed while one gift came with every 60.00 spent; it is reordered once the step is 70.00.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(ProductFixture::class, ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']], 'gift'),
    DataFixture(ProductFixture::class, ['price' => 60, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
    DataFixture(
        RuleFixture::class,
        [
            'simple_action' => GiftRuleActionInterface::CODE,
            'discount_amount' => 1,
            'discount_step' => 60,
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
class ReorderedGiftSpendTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testAReorderedGiftCountsNothingTowardsTheGiftTheNewCartEarns(): void
    {
        $order = $this->object(OrderInterface::class, DataFixtureStorageManager::getStorage()->get('order'));
        $giftSku = $this->fixtureValue('gift', 'sku');
        self::assertCount(
            1,
            array_filter($order->getItems(), static fn (OrderItemInterface $item): bool => $item->getSku() === $giftSku),
            'The order holds the gift item.'
        );
        $rule =$this->object(Rule::class, DataFixtureStorageManager::getStorage()->get('gift_rule'));
        $rule->setData('discount_step', 70);
        $rule->save();
        $this->nextRequest();

        $newCartId = $this->object(Reorder::class, Bootstrap::getObjectManager()->get(Reorder::class))
            ->execute((string)$order->getIncrementId(), (string)$order->getStoreId())
            ->getCart()
            ->getId();

        $stored = $this->storedCart((int)$newCartId);
        self::assertSame(
            [$this->fixtureValue('product', 'sku')],
            array_map(static fn (Item $line): string => (string)$line->getSku(), $this->visibleLines($stored)),
            'The new cart holds the bought line and no line of the gift product.'
        );
        self::assertSame(
            [$this->fixtureId('gift_rule') => 6000],
            $this->object(
                QuoteGiftStateInterface::class,
                Bootstrap::getObjectManager()->get(QuoteGiftStateInterface::class)
            )->spentOf($stored)
        );
    }
}
