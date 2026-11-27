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
use Hryvinskyi\FreeGift\Model\SalableGiftProduct;
use Hryvinskyi\FreeGift\Model\TotalsReconciliation;
use Hryvinskyi\FreeGift\Plugin\ReconcileGiftsOnCollectTotals;
use Hryvinskyi\FreeGift\Test\Integration\Counting\CountingProductRepository;
use Hryvinskyi\FreeGift\Test\Integration\Counting\CountingStockRegistry;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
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
 * A gift the cart earns but that cannot be sold costs no product load: its stock is read cheaply first, and the gift
 * product is loaded only when that read says it can be sold. Once found unsellable, the gift is not looked up again
 * in the same request, however often the cart's totals are collected.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(
        ProductFixture::class,
        [
            'price' => 14.99,
            'custom_attributes' => ['tax_class_id' => '0'],
            'extension_attributes' => ['stock_item' => ['qty' => 0, 'is_in_stock' => false]],
        ],
        'gift'
    ),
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
class UnavailableGiftCostTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testAnOutOfStockGiftTheCartEarnsIsLookedUpOnceAndNeverLoaded(): void
    {
        $cartId = $this->fixtureId('cart');
        $objectManager = $this->object(ObjectManager::class, Bootstrap::getObjectManager());
        $products = $this->object(
            CountingProductRepository::class,
            $objectManager->create(CountingProductRepository::class)
        );
        $products->watchedSku = $this->fixtureValue('gift', 'sku');
        $objectManager->addSharedInstance($products, ProductRepository::class);
        // Built by hand so that the plugins on the stock registry run on the registry it delegates to, after the count
        $stock = new CountingStockRegistry(
            $this->object(StockRegistryInterface::class, $objectManager->get(StockRegistryInterface::class))
        );
        $stock->watchedSku = $this->fixtureValue('gift', 'sku');
        $objectManager->addSharedInstance($stock, StockRegistryInterface::class, true);
        $rebuilt = [
            ReconcileGiftsOnCollectTotals::class,
            TotalsReconciliation::class,
            GiftReconciler::class,
            GiftLineWriter::class,
            SalableGiftProduct::class,
        ];
        foreach ($rebuilt as $className) {
            $objectManager->removeSharedInstance($className);
        }

        $quote = $this->storedCart($cartId);
        foreach ([1, 2] as $collection) {
            $quote->setData('totals_collected_flag', false);
            $quote->collectTotals();
        }

        self::assertSame(
            [$this->fixtureId('gift_rule') => 7000],
            $this->object(
                QuoteGiftStateInterface::class,
                $objectManager->get(QuoteGiftStateInterface::class)
            )->spentOf($quote),
            'The cart earns the gift.'
        );
        self::assertSame(['gift lines' => 0, 'gift stock lookups' => 1, 'gift loads' => 0], [
            'gift lines' => count($this->giftLines($quote)),
            'gift stock lookups' => $stock->watchedLookups,
            'gift loads' => $products->watchedLoads,
        ]);
    }
}
