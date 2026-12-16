<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\ConfigurableProduct\Test\Fixture\AddProductToCart as AddConfigurableProductToCartFixture;
use Magento\ConfigurableProduct\Test\Fixture\Attribute as AttributeFixture;
use Magento\ConfigurableProduct\Test\Fixture\Product as ConfigurableProductFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A line the shopper already had in the cart keeps its price when the next add earns the gift
 *
 * Both lines are variants of one configurable product. The storefront saves the cart after the add has collected its
 * totals, so anything the gift's own save leaves behind on the older line reaches the database through that save.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(ProductFixture::class, ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']], 'gift'),
    DataFixture(ProductFixture::class, ['price' => 10, 'custom_attributes' => ['tax_class_id' => '0']], 'white'),
    DataFixture(ProductFixture::class, ['price' => 10, 'custom_attributes' => ['tax_class_id' => '0']], 'black'),
    DataFixture(AttributeFixture::class, as: 'colour'),
    DataFixture(
        ConfigurableProductFixture::class,
        [
            'custom_attributes' => ['tax_class_id' => '0'],
            '_options' => ['$colour$'],
            '_links' => ['$white$', '$black$'],
        ],
        'light'
    ),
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
    DataFixture(
        AddConfigurableProductToCartFixture::class,
        ['cart_id' => '$cart.id$', 'product_id' => '$light.id$', 'child_product_id' => '$white.id$', 'qty' => 6]
    ),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
]
class BoughtLineBesideNewGiftTest extends TestCase
{
    use GiftCartTrait;
    use StorefrontCartTrait;

    /**
     * @return void
     */
    public function testTheLineAlreadyInTheCartKeepsItsPriceWhenAnotherVariantEarnsTheGift(): void
    {
        $cartId = $this->fixtureId('cart');
        $whiteLineId = $this->lineId($this->onlyBoughtLine($this->storedCart($cartId)));

        $cart = $this->storefrontCart($cartId);
        $black = $this->product('black')->getData($this->fixtureValue('colour', 'attribute_code'));
        $cart->addProduct(
            $this->product('light'),
            ['qty' => 6, 'super_attribute' => [$this->fixtureId('colour') => $black]]
        );
        $cart->save();

        $stored = $this->storedCart($cartId);
        $this->onlyGiftLine($stored);
        $lines = [];
        foreach ($this->boughtLines($stored) as $line) {
            $lines[$line->getSku()] = [
                'price' => $this->amount($line->getPrice()),
                'price with tax' => $this->amount($line->getData('price_incl_tax')),
                'row total' => $this->amount($line->getData('row_total')),
            ];
            if ($line->getSku() === $this->fixtureValue('white', 'sku')) {
                self::assertSame($whiteLineId, $this->lineId($line), 'The line is the one the shopper had.');
            }
        }
        $sixLights = ['price' => 10.0, 'price with tax' => 10.0, 'row total' => 60.0];
        self::assertEquals(
            [$this->fixtureValue('white', 'sku') => $sixLights, $this->fixtureValue('black', 'sku') => $sixLights],
            $lines
        );
    }

    /**
     * Load a fixture product as the storefront's add action does
     *
     * The action names the store, so the catalog's repository gives it the very object the cart's save reads later in
     * the request, with the options the add has put on it.
     *
     * @param string $fixture Fixture name of the product
     * @return Product
     */
    private function product(string $fixture): Product
    {
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$this->object(
            StoreManagerInterface::class,
            $objectManager->get(StoreManagerInterface::class)
        )->getStore()->getId();
        $repository = $this->object(
            ProductRepositoryInterface::class,
            $objectManager->get(ProductRepositoryInterface::class)
        );

        return $this->object(Product::class, $repository->getById($this->fixtureId($fixture), false, $storeId));
    }
}
