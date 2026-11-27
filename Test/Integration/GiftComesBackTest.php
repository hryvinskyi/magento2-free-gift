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
 * A gift line the cart loses because it no longer earns the gift is not a gift the shopper declined: it comes back
 * once the cart earns it again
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
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
]
class GiftComesBackTest extends TestCase
{
    use GiftCartTrait;
    use StorefrontCartTrait;

    /**
     * @return void
     */
    public function testAGiftLineTheCartLostComesBackWhenTheCartEarnsTheGiftAgain(): void
    {
        $cartId = $this->fixtureId('cart');
        $this->changeBoughtQty($cartId, 6);
        self::assertSame([], $this->giftLines($this->storedCart($cartId)), 'The gift line left the cart.');

        $this->changeBoughtQty($cartId, 7);

        self::assertSame(1.0, (float)$this->onlyGiftLine($this->storedCart($cartId))->getQty());
    }

    /**
     * Change the quantity of the cart's bought line, as the storefront's cart update does
     *
     * @param int $cartId Cart id
     * @param float $qty New quantity
     * @return void
     */
    private function changeBoughtQty(int $cartId, float $qty): void
    {
        $cart = $this->storefrontCart($cartId);
        $cart->updateItems([$this->lineId($this->onlyBoughtLine($cart->getQuote())) => ['qty' => $qty]])->save();
    }
}
