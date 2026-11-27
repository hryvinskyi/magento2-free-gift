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
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A gift line the shopper removes stays out of that cart: a rule gives one gift for every 70.00 spent and the cart
 * holds one item of 80.00. The cart remembers the declined rule, and the customer's cart takes it over when the guest
 * cart merges into it at login.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class DeclinedGiftTest extends TestCase
{
    use GiftCartTrait;
    use StorefrontCartTrait;

    private const GIFT = ['price' => 14.99, 'custom_attributes' => ['tax_class_id' => '0']];
    private const EIGHTY_POUNDS = ['price' => 80, 'custom_attributes' => ['tax_class_id' => '0']];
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
        DataFixture(ProductFixture::class, self::EIGHTY_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftTheShopperRemovedIsNotAddedAgainWhenTheCartChanges(): void
    {
        $cartId = $this->fixtureId('cart');
        $this->removeGiftLine($cartId);

        $cart = $this->storefrontCart($cartId);
        $cart->updateItems([$this->lineId($this->onlyBoughtLine($cart->getQuote())) => ['qty' => 2]])->save();

        $stored = $this->storedCart($cartId);
        self::assertSame(
            [[$this->fixtureValue('product', 'sku'), 2.0]],
            $this->skusAndQtys($stored),
            'The cart holds the bought line at its new quantity and no gift line.'
        );
        self::assertSame([$this->fixtureId('gift_rule')], $this->giftState()->declinedRuleIds($stored));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::EIGHTY_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'customer_cart')
    ]
    public function testAGiftTheGuestRemovedStaysOutOfTheCustomerCartAfterLogin(): void
    {
        $guestCartId = $this->fixtureId('cart');
        $this->removeGiftLine($guestCartId);
        self::assertSame(
            [$this->fixtureId('gift_rule')],
            $this->giftState()->declinedRuleIds($this->storedCart($guestCartId)),
            'The guest cart remembers the declined gift.'
        );

        $this->storefrontCart($guestCartId);
        $this->object(CustomerSession::class, Bootstrap::getObjectManager()->get(CustomerSession::class))
            ->setCustomerId($this->fixtureId('customer'));
        $this->checkoutSession()->loadCustomerQuote();

        self::assertSame(
            [[$this->fixtureValue('product', 'sku'), 1.0]],
            $this->skusAndQtys($this->storedCart($this->fixtureId('customer_cart'))),
            'The customer cart holds the merged bought line and no gift line.'
        );
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::EIGHTY_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testAGiftLineCannotBeEditedIntoAnotherLine(): void
    {
        $cart = $this->storefrontCart($this->fixtureId('cart'));
        $giftLineId = $this->lineId($this->onlyGiftLine($cart->getQuote()));

        try {
            $cart->updateItem($giftLineId, ['qty' => 1]);
            self::fail('Editing the gift line is refused.');
        } catch (LocalizedException $exception) {
            self::assertSame('The free gift cannot be changed.', $exception->getMessage());
        }

        $quote = $cart->getQuote();
        $gift = $this->onlyGiftLine($quote);
        self::assertSame([$giftLineId, 0.0], [$this->lineId($gift), $this->amount($gift->getCustomPrice())]);
        self::assertSame([], $this->giftState()->declinedRuleIds($quote));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(ProductFixture::class, self::EIGHTY_POUNDS, 'product'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
    ]
    public function testACartWhoseLastLineIsRemovedStoresNoSpentAmountAndKeepsItsDeclines(): void
    {
        $cartId = $this->fixtureId('cart');
        $ruleId = $this->fixtureId('gift_rule');
        $this->removeGiftLine($cartId);
        self::assertSame([$ruleId => 8000], $this->giftState()->spentOf($this->storedCart($cartId)));

        $cart = $this->storefrontCart($cartId);
        $cart->removeItem($this->lineId($this->onlyBoughtLine($cart->getQuote())))->save();

        $stored = $this->storedCart($cartId);
        self::assertSame(
            ['spent' => [], 'declined' => [$ruleId]],
            ['spent' => $this->giftState()->spentOf($stored), 'declined' => $this->giftState()->declinedRuleIds($stored)]
        );
    }

    /**
     * Remove the gift line from a cart that holds it, as the storefront's cart delete action does
     *
     * @param int $cartId Cart id
     * @return void
     */
    private function removeGiftLine(int $cartId): void
    {
        $cart = $this->storefrontCart($cartId);
        $cart->removeItem($this->lineId($this->onlyGiftLine($cart->getQuote())))->save();
    }

    /**
     * Get the SKU and the quantity of every visible line of a cart
     *
     * @param Quote $quote Cart
     * @return list<array{0: string, 1: float}>
     */
    private function skusAndQtys(Quote $quote): array
    {
        return array_map(
            static fn (Item $line): array => [(string)$line->getSku(), (float)$line->getQty()],
            $this->visibleLines($quote)
        );
    }

    /**
     * Get the reader of a cart's gift state
     *
     * @return QuoteGiftStateInterface
     */
    private function giftState(): QuoteGiftStateInterface
    {
        return $this->object(
            QuoteGiftStateInterface::class,
            Bootstrap::getObjectManager()->get(QuoteGiftStateInterface::class)
        );
    }
}
