<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGift\Model\SpentAmountInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\Tax\Test\Fixture\TaxRate as TaxRateFixture;
use Magento\Tax\Test\Fixture\TaxRule as TaxRuleFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The amount a cart spent towards a gift rule, on the real totals: one line of 80.00 including 20% tax, with a 10%
 * discount rule applied before the gift rule. By default it is the row total with tax less the discount; the website
 * can leave the discount in, or count the row total without tax. Configuration fixtures are read per test method
 * only, so each method sets the store's tax calculation itself. Each test runs on a fresh application: the shared
 * sales rule validator keeps the rules it loaded per address, and a later test's cart can carry the same address key.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(TaxRateFixture::class, ['rate' => 20, 'tax_country_id' => 'US'], 'tax_rate'),
    DataFixture(
        TaxRuleFixture::class,
        ['customer_tax_class_ids' => [3], 'product_tax_class_ids' => [2], 'tax_rate_ids' => ['$tax_rate.id$']]
    ),
    DataFixture(ProductFixture::class, ['price' => 80], 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(
        RuleFixture::class,
        [
            'simple_action' => Rule::BY_PERCENT_ACTION,
            'discount_amount' => 10,
            'stop_rules_processing' => 0,
            'sort_order' => 0,
        ]
    ),
    DataFixture(
        RuleFixture::class,
        [
            'simple_action' => GiftRuleActionInterface::CODE,
            'discount_amount' => 1,
            'discount_step' => 70,
            'stop_rules_processing' => 0,
            'sort_order' => 10,
        ],
        'gift_rule'
    )
]
class SpentAmountTest extends TestCase
{
    /**
     * @return void
     */
    #[
        Config('tax/calculation/price_includes_tax', '1', 'store', 'default'),
        Config('tax/calculation/discount_tax', '1', 'store', 'default')
    ]
    public function testTheSpentAmountIsTheRowTotalWithTaxLessTheDiscount(): void
    {
        self::assertSame(7200, $this->spentTowardsTheGiftRule());
    }

    /**
     * @return void
     */
    #[
        Config('tax/calculation/price_includes_tax', '1', 'store', 'default'),
        Config('tax/calculation/discount_tax', '1', 'store', 'default'),
        Config('free_gift/spent/subtract_discount', '0', 'website', 'base')
    ]
    public function testAWebsiteThatLeavesDiscountsInCountsTheRowTotalWithTax(): void
    {
        self::assertSame(8000, $this->spentTowardsTheGiftRule());
    }

    /**
     * @return void
     */
    #[
        Config('tax/calculation/price_includes_tax', '1', 'store', 'default'),
        Config('tax/calculation/discount_tax', '1', 'store', 'default'),
        Config('free_gift/spent/include_tax', '0', 'website', 'base')
    ]
    public function testAWebsiteThatLeavesTaxOutCountsTheRowTotalWithoutTaxLessTheDiscount(): void
    {
        self::assertSame(5867, $this->spentTowardsTheGiftRule());
    }

    /**
     * Collect the cart's totals and get the amount it spent towards the gift rule, in minor units
     *
     * @return int
     */
    private function spentTowardsTheGiftRule(): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $fixtures = DataFixtureStorageManager::getStorage();
        $cartId = $this->object(CartInterface::class, $fixtures->get('cart'))->getId();

        $quote = $this->object(
            Quote::class,
            $this->object(CartRepositoryInterface::class, $objectManager->get(CartRepositoryInterface::class))
                ->get($cartId)
        );
        $quote->setData('totals_collected_flag', false);
        $quote->collectTotals();

        return $this->object(SpentAmountInterface::class, $objectManager->get(SpentAmountInterface::class))
            ->of($this->object(Rule::class, $fixtures->get('gift_rule')), $quote->getShippingAddress());
    }

    /**
     * Check that an object the container or a fixture gave is of the requested type
     *
     * @template T of object
     * @param class-string<T> $type Interface or class requested
     * @param mixed $object Object given
     * @return T
     */
    private function object(string $type, mixed $object): object
    {
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('Expected a %s.', $type));
        }

        return $object;
    }
}
