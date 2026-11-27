<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\SalesRule\Model\Rule;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cart price rule table keeps the spend per step as a whole number, so a gift rule saved with pence in its step is
 * refused rather than silently cut to the pound below; a rule of any other action saves as it always did
 */
#[DbIsolation(true)]
class GiftRuleStepTest extends TestCase
{
    /**
     * @return void
     */
    public function testAGiftRuleWithPenceInItsStepIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage(
            'Discount Qty Step (Buy X) is the amount to spend per step and must be a whole amount for a free gift rule.'
        );

        $this->saveRule(GiftRuleActionInterface::CODE, '49.99');
    }

    /**
     * @return void
     */
    public function testARuleOfAnotherActionWithPenceInItsStepIsSaved(): void
    {
        self::assertGreaterThan(0, $this->saveRule(Rule::BY_PERCENT_ACTION, '49.99'));
    }

    /**
     * Save a new cart price rule of the given action and spend per step, and get its id
     *
     * @param string $action Rule action
     * @param string $step Spend per step, as the rule form posts it
     * @return int
     */
    private function saveRule(string $action, string $step): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $websiteId = $this->object(StoreManagerInterface::class, $objectManager->get(StoreManagerInterface::class))
            ->getWebsite()
            ->getId();
        $rule = $this->object(Rule::class, $objectManager->create(Rule::class));
        $rule->setData([
            'name' => 'Rule with a step',
            'is_active' => 1,
            'website_ids' => [$websiteId],
            'customer_group_ids' => [0, 1, 2, 3],
            'coupon_type' => Rule::COUPON_TYPE_NO_COUPON,
            'simple_action' => $action,
            'discount_amount' => 1,
            'discount_step' => $step,
            'stop_rules_processing' => 0,
        ]);
        $this->resource()->save($rule);
        $ruleId = $rule->getId();
        self::assertIsNumeric($ruleId);

        return (int)$ruleId;
    }

    /**
     * Get the resource that saves and loads cart price rules
     *
     * @return RuleResource
     */
    private function resource(): RuleResource
    {
        return $this->object(RuleResource::class, Bootstrap::getObjectManager()->get(RuleResource::class));
    }

    /**
     * Check that an object the container gave is of the requested type
     *
     * @template T of object
     * @param class-string<T> $type Interface or class requested
     * @param mixed $object Object the container gave
     * @return T
     */
    private function object(string $type, mixed $object): object
    {
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The container gave an object that is not a %s.', $type));
        }

        return $object;
    }
}
