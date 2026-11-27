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
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A cart line whose stored request carries a past gift's mark, which reached the cart without being added through the
 * cart, is never charged and never earns a gift: it counts nothing towards the amount spent and leaves the cart at the
 * next totals collection. A rule gives one gift for every 70.00 spent; the cart holds an item of 60.00 and a line of
 * the gift product at 14.99, so it earns the gift only while that line counts.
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
            'discount_step' => 70,
            'stop_rules_processing' => 0,
            'free_gift_skus' => '$gift.sku$',
        ],
        'gift_rule'
    ),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$gift.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$'])
]
class PastGiftLineTest extends TestCase
{
    use GiftCartTrait;

    /**
     * @return void
     */
    public function testALineMarkedAsAPastGiftCountsNothingAndLeavesTheCart(): void
    {
        $cartId = $this->fixtureId('cart');
        $giftSku = $this->fixtureValue('gift', 'sku');
        $quote = $this->activeCart($cartId);
        self::assertCount(1, $this->giftLines($quote), 'While the bought line of the gift product counts, the cart earns the gift.');

        $this->markAsPastGift($this->boughtLineOf($this->visibleLines($quote), $giftSku));
        $quote->setData('totals_collected_flag', false);
        $this->cartRepository()->save($quote);

        $stored = $this->storedCart($cartId);
        self::assertSame(
            [$this->fixtureValue('product', 'sku')],
            array_map(static fn (Item $line): string => (string)$line->getSku(), $this->visibleLines($stored)),
            'The cart holds the bought line only: the marked line left, and the gift with it.'
        );
        self::assertSame(
            [$this->fixtureId('gift_rule') => 6000],
            $this->object(
                QuoteGiftStateInterface::class,
                Bootstrap::getObjectManager()->get(QuoteGiftStateInterface::class)
            )->spentOf($stored)
        );
    }

    /**
     * Get the line of a product the shopper bought
     *
     * @param list<Item> $lines Cart lines
     * @param string $sku Product SKU
     * @return Item
     */
    private function boughtLineOf(array $lines, string $sku): Item
    {
        foreach ($lines as $line) {
            if ($line->getSku() === $sku && !$this->giftItemIdentifier()->isGift($line)) {
                return $line;
            }
        }

        throw new \LogicException(sprintf('The cart holds no bought line of %s.', $sku));
    }

    /**
     * Write the gift rule into a line's stored request, as the request of a gift line carries it
     *
     * @param Item $line Cart line
     * @return void
     */
    private function markAsPastGift(Item $line): void
    {
        $serializer = $this->object(Json::class, Bootstrap::getObjectManager()->get(Json::class));
        $stored = $this->object(Option::class, $line->getOptionByCode('info_buyRequest'));
        $value = $stored->getValue();
        self::assertIsString($value, 'The line keeps the request it was added with.');
        $request = $serializer->unserialize($value);
        self::assertIsArray($request);
        $request['free_gift_rule_id'] = $this->fixtureId('gift_rule');
        $stored->setValue((string)$serializer->serialize($request));
    }
}
