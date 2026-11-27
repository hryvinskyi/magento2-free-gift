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
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * What a gift line falls back to when the cart cannot hold it as earned: a gift whose stock cannot cover the quantity
 * earned is left out, a gift line keeps its quantity when the stock cannot cover a larger one, and a gift line that
 * carries a price is free again at the next collection. None of it leaves an error on the cart.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class GiftLineFallbacksTest extends TestCase
{
    use GiftCartTrait;

    private const TEN_POUNDS = ['price' => 10, 'custom_attributes' => ['tax_class_id' => '0']];
    private const ONE_IN_STOCK = [
        'price' => 14.99,
        'custom_attributes' => ['tax_class_id' => '0'],
        'extension_attributes' => ['stock_item' => ['qty' => 1, 'is_in_stock' => true]],
    ];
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
        DataFixture(ProductFixture::class, self::ONE_IN_STOCK, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 6]),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftWhoseStockCannotCoverTheQuantityEarnedIsLeftOutWithoutAnError(): void
    {
        $quote = $this->activeCart($this->fixtureId('cart'));
        $this->updateQty($quote, $this->onlyBoughtLine($quote), 14);

        self::assertSame([], $this->giftLines($quote));
        self::assertFalse((bool)$quote->getData('has_error'), 'The cart carries no error.');
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::ONE_IN_STOCK, 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftLineKeepsItsQuantityWhenTheStockCannotCoverTheQuantityEarned(): void
    {
        $cartId = $this->fixtureId('cart');
        $quote = $this->activeCart($cartId);
        $this->updateQty($quote, $this->onlyBoughtLine($quote), 14);

        self::assertSame(1.0, (float)$this->onlyGiftLine($quote)->getQty());
        self::assertFalse((bool)$quote->getData('has_error'), 'The cart carries no error.');
        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']], 'gift'),
        DataFixture(ProductFixture::class, self::TEN_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftLineThatCarriesAPriceIsFreeAgainAtTheNextCollection(): void
    {
        $cartId = $this->fixtureId('cart');
        $quote = $this->activeCart($cartId);
        $gift = $this->onlyGiftLine($quote);
        $gift->setCustomPrice(5);
        $gift->setOriginalCustomPrice(5);
        $this->cartRepository()->save($quote);

        $stored = $this->storedCart($cartId);
        self::assertSame(0.0, $this->amount($this->onlyGiftLine($stored)->getData('row_total')));
        self::assertSame(70.0, $this->amount($stored->getSubtotal()));
    }
}
