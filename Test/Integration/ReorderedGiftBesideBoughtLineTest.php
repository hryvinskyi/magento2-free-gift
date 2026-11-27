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
 * A reorder of an order that holds both a bought unit and the gift of one product keeps them apart: the bought unit
 * comes back at its price, the past gift is refused without touching it, and the cart holds the gift line it earns. A rule gives
 * one gift of 14.99 for every 70.00 spent; the order holds an item of 70.00, a bought gift product and the gift, in
 * the order each test names.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class ReorderedGiftBesideBoughtLineTest extends TestCase
{
    use GiftCartTrait;

    private const GIFT = ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']];
    private const SEVENTY_POUNDS = ['price' => 70, 'custom_attributes' => ['tax_class_id' => '0']];
    private const GIFT_RULE = [
        'simple_action' => GiftRuleActionInterface::CODE,
        'discount_amount' => 1,
        'discount_step' => 70,
        'stop_rules_processing' => 0,
        'free_gift_skus' => '$gift.sku$',
    ];

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::SEVENTY_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$gift.id$']),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order')
    ]
    public function testABoughtUnitOrderedBeforeTheGiftComesBackAtItsPriceBesideTheEarnedGift(): void
    {
        self::assertSame($this->expectedLines(), $this->linesOfReorderedCart());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::SEVENTY_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$gift.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order')
    ]
    public function testABoughtUnitOrderedAfterTheGiftComesBackAtItsPriceBesideTheEarnedGift(): void
    {
        self::assertSame($this->expectedLines(), $this->linesOfReorderedCart());
    }

    /**
     * Get the lines the reordered cart must hold, one unit each: the item of 70.00, the bought gift product at its price,
     * and the gift
     *
     * @return list<array{0: string, 1: float, 2: float|null, 3: bool}>
     */
    private function expectedLines(): array
    {
        $giftSku = $this->fixtureValue('gift', 'sku');
        $lines = [
            [$this->fixtureValue('product', 'sku'), 1.0, 70.0, false],
            [$giftSku, 1.0, 14.99, false],
            [$giftSku, 1.0, 0.0, true],
        ];
        sort($lines);

        return $lines;
    }

    /**
     * Reorder the fixture's order in a later request and get the SKU, the quantity, the price and the gift mark of every
     * visible line of the new cart, sorted
     *
     * @return list<array{0: string, 1: float, 2: float|null, 3: bool}>
     */
    private function linesOfReorderedCart(): array
    {
        $order = $this->object(OrderInterface::class, DataFixtureStorageManager::getStorage()->get('order'));
        $giftSku = $this->fixtureValue('gift', 'sku');
        self::assertCount(
            2,
            array_filter($order->getItems(), static fn (OrderItemInterface $item): bool => $item->getSku() === $giftSku),
            'The order holds a bought item and the gift item of the gift product.'
        );

        $this->nextRequest();
        $newCartId = $this->object(Reorder::class, Bootstrap::getObjectManager()->get(Reorder::class))
            ->execute((string)$order->getIncrementId(), (string)$order->getStoreId())
            ->getCart()
            ->getId();

        $lines = array_map(
            fn (Item $line): array => [
                (string)$line->getSku(),
                (float)$line->getQty(),
                $this->amount($line->getPrice()),
                $this->giftItemIdentifier()->isGift($line),
            ],
            $this->visibleLines($this->storedCart((int)$newCartId))
        );
        sort($lines);

        return $lines;
    }
}
