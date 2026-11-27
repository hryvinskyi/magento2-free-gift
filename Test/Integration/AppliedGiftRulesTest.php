<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGift\Model\AppliedGiftRulesInterface;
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
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The gift rules of a cart address on the real totals: the rule engine applies a gift rule like any cart price rule,
 * the address offers only its gift rules, an address without lines offers none, and a gift rule counts as applied
 * only when the latest totals collection applied it to a line. Each test runs on a fresh application: the shared
 * sales rule validator keeps the rules it loaded per address, and a later test's cart can carry the same address key.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class AppliedGiftRulesTest extends TestCase
{
    private const GROUP_GENERAL = 1;
    private const COUPON = 'FREE-GIFT-APPLIED';

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 100], 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(
            RuleFixture::class,
            ['simple_action' => Rule::BY_PERCENT_ACTION, 'discount_amount' => 10, 'stop_rules_processing' => 0]
        ),
        DataFixture(
            RuleFixture::class,
            [
                'simple_action' => GiftRuleActionInterface::CODE,
                'discount_amount' => 1,
                'discount_step' => 70,
                'stop_rules_processing' => 0,
            ],
            'open_gift_rule'
        ),
        DataFixture(
            RuleFixture::class,
            [
                'simple_action' => GiftRuleActionInterface::CODE,
                'discount_amount' => 1,
                'discount_step' => 70,
                'stop_rules_processing' => 0,
                'customer_group_ids' => [self::GROUP_GENERAL],
            ],
            'closed_gift_rule'
        )
    ]
    public function testTheGiftRuleTheCartMeetsIsAppliedAndOneWhoseCustomerGroupExcludesTheCartIsNot(): void
    {
        $quote = $this->collectedCart();
        $openRule = $this->rule('open_gift_rule');
        $closedRule = $this->rule('closed_gift_rule');
        $giftRules = $this->service();

        self::assertSame(
            [$this->idOf($openRule)],
            array_map($this->idOf(...), $giftRules->forAddress($quote->getShippingAddress()))
        );
        self::assertTrue($giftRules->isApplied($openRule, $quote->getShippingAddress()));
        self::assertFalse($giftRules->isApplied($closedRule, $quote->getShippingAddress()));
        self::assertSame([], $giftRules->forAddress($quote->getBillingAddress()));
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 100], 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(
            RuleFixture::class,
            [
                'simple_action' => GiftRuleActionInterface::CODE,
                'discount_amount' => 1,
                'discount_step' => 70,
                'stop_rules_processing' => 0,
                'coupon_code' => self::COUPON,
            ],
            'coupon_gift_rule'
        )
    ]
    public function testAGiftRuleTheCartNoLongerMeetsIsNotAppliedAfterTheNextCollection(): void
    {
        $quote = $this->collectedCart(self::COUPON);
        $rule = $this->rule('coupon_gift_rule');
        $giftRules = $this->service();
        self::assertTrue($giftRules->isApplied($rule, $quote->getShippingAddress()));

        $quote->setCouponCode('');
        $quote->setData('totals_collected_flag', false);
        $quote->collectTotals();

        self::assertFalse($giftRules->isApplied($rule, $quote->getShippingAddress()));
    }

    /**
     * Load the fixture cart, give it a coupon code, and collect its totals
     *
     * @param string $couponCode Coupon code the shopper entered, or an empty one
     * @return Quote
     */
    private function collectedCart(string $couponCode = ''): Quote
    {
        $cartId = $this->object(CartInterface::class, DataFixtureStorageManager::getStorage()->get('cart'))->getId();
        $repository = Bootstrap::getObjectManager()->get(CartRepositoryInterface::class);
        $quote = $this->object(Quote::class, $this->object(CartRepositoryInterface::class, $repository)->get($cartId));
        $quote->setCouponCode($couponCode);
        $quote->setData('totals_collected_flag', false);
        $quote->collectTotals();

        return $quote;
    }

    /**
     * Get a cart price rule a fixture saved
     *
     * @param string $name Fixture name
     * @return Rule
     */
    private function rule(string $name): Rule
    {
        return $this->object(Rule::class, DataFixtureStorageManager::getStorage()->get($name));
    }

    /**
     * Get the id of a saved cart price rule
     *
     * @param Rule $rule Saved rule
     * @return int
     */
    private function idOf(Rule $rule): int
    {
        $ruleId = $rule->getId();
        self::assertIsNumeric($ruleId);

        return (int)$ruleId;
    }

    /**
     * Get the gift rules service of the real container
     *
     * @return AppliedGiftRulesInterface
     */
    private function service(): AppliedGiftRulesInterface
    {
        return $this->object(
            AppliedGiftRulesInterface::class,
            Bootstrap::getObjectManager()->get(AppliedGiftRulesInterface::class)
        );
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
