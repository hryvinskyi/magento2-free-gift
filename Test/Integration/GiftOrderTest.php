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
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The gift line of a cart becomes an order item that keeps what made it a gift: no charge against the product's
 * catalog price, the rule among the rules applied, and the rule's id in the request the item was bought with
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
    DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$'])
]
class GiftOrderTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testThePlacedOrderKeepsTheGiftAtNoChargeWithItsRule(): void
    {
        $ruleId = $this->fixtureId('gift_rule');
        $giftSku = $this->fixtureValue('gift', 'sku');

        $giftItems = [];
        foreach ($this->placeOrder($this->fixtureId('cart'))->getItems() as $item) {
            if ($item->getSku() === $giftSku) {
                $giftItems[] = $this->object(OrderItem::class, $item);
            }
        }

        self::assertCount(1, $giftItems, 'The order holds one item of the gift product.');
        $gift = $giftItems[0];
        $buyRequest = $gift->getProductOptionByCode('info_buyRequest');
        self::assertSame(0.0, $this->amount($gift->getPrice()));
        self::assertSame(14.99, $this->amount($gift->getOriginalPrice()));
        self::assertContains((string)$ruleId, explode(',', (string)$gift->getAppliedRuleIds()));
        $buyRequestRuleId = $buyRequest['free_gift_rule_id'] ?? null;
        self::assertSame((string)$ruleId, is_scalar($buyRequestRuleId) ? (string)$buyRequestRuleId : null);
    }
}
