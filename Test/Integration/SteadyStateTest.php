<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGift\Model\GiftLineWriter;
use Hryvinskyi\FreeGift\Model\GiftReconciler;
use Hryvinskyi\FreeGift\Model\TotalsReconciliation;
use Hryvinskyi\FreeGift\Plugin\ReconcileGiftsOnCollectTotals;
use Hryvinskyi\FreeGift\Test\Integration\Counting\CountingProductRepository;
use Hryvinskyi\FreeGift\Test\Integration\Counting\CountingQuoteResource;
use Hryvinskyi\FreeGift\Test\Integration\Counting\CountingTotalsCollector;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Quote\Model\Quote\TotalsCollector;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * A cart whose gift lines already match what it earns costs nothing more than its own totals collection: the totals
 * are collected once, no gift product is loaded and the cart is not saved
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(ProductFixture::class, ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']], 'gift'),
    DataFixture(ProductFixture::class, ['price' => 10, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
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
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$'])
]
class SteadyStateTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testACartThatHoldsItsGiftIsCollectedOnceWithNoProductLoadAndNoSave(): void
    {
        $cartId = $this->fixtureId('cart');
        self::assertCount(1, $this->giftLines($this->storedCart($cartId)), 'The cart starts with the gift line.');

        $objectManager = $this->object(ObjectManager::class, Bootstrap::getObjectManager());
        $collector = $this->object(
            CountingTotalsCollector::class,
            $objectManager->create(CountingTotalsCollector::class)
        );
        $products = $this->object(
            CountingProductRepository::class,
            $objectManager->create(CountingProductRepository::class)
        );
        $products->watchedSku = $this->fixtureValue('gift', 'sku');
        $carts = $this->object(CountingQuoteResource::class, $objectManager->create(CountingQuoteResource::class));
        $objectManager->addSharedInstance($collector, TotalsCollector::class);
        $objectManager->addSharedInstance($products, ProductRepository::class);
        $objectManager->addSharedInstance($carts, QuoteResource::class);
        foreach (
            [ReconcileGiftsOnCollectTotals::class, TotalsReconciliation::class, GiftReconciler::class, GiftLineWriter::class]
            as $className
        ) {
            $objectManager->removeSharedInstance($className);
        }

        $quote = $this->storedCart($cartId);
        $quote->setData('totals_collected_flag', false);
        $quote->collectTotals();

        self::assertCount(1, $this->giftLines($quote), 'The gift line stays.');
        self::assertSame(
            ['collections' => 1, 'gift loads' => 0, 'saves' => 0],
            ['collections' => $collector->collections, 'gift loads' => $products->watchedLoads, 'saves' => $carts->saves]
        );
    }
}
