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
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A cart held by two objects in one request is given one gift line
 *
 * The gift rule is created after the cart, so the cart holds the spend that earns a gift and no gift line yet. Both
 * objects then read the cart before either adds the gift, which is what the platform gives the second object of a
 * cart whose first object has already added one.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(ProductFixture::class, ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']], 'gift'),
    DataFixture(ProductFixture::class, ['price' => 10, 'custom_attributes' => ['tax_class_id' => '0']], 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 7]),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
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
    )
]
class TwoCartObjectsTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testTheCartTwoObjectsHoldInOneRequestIsGivenOneGiftLine(): void
    {
        $cartId = $this->fixtureId('cart');
        $this->nextRequest();

        $first = $this->activeCart($cartId);
        $second = $this->storedCart($cartId);
        self::assertSame([], $this->giftLines($second), 'Both objects read the cart before it holds a gift line.');

        $this->collectTotals($first);
        $this->collectTotals($second);

        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty());
    }

    /**
     * Collect the totals of a cart, as a request that reads the cart does
     *
     * @param Quote $quote Cart
     * @return void
     */
    private function collectTotals(Quote $quote): void
    {
        $quote->getShippingAddress()->setCollectShippingRates(true);
        $quote->setData('totals_collected_flag', false);
        $quote->collectTotals();
    }
}
