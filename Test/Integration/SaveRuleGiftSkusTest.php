<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\SalesRule\Model\Rule;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Saving a cart price rule saves the gift SKUs it carries, in their order; a save that carries an empty value clears
 * them, and a save that carries no gift SKUs at all leaves the saved ones as they are
 */
#[DbIsolation(true)]
class SaveRuleGiftSkusTest extends TestCase
{
    private const GIFT_SKUS = 'free_gift_skus';

    /**
     * @return void
     */
    public function testGiftSkusAreSavedWithTheRuleOnlyWhenTheSaveCarriesThem(): void
    {
        $ruleId = $this->saveRule(null, [self::GIFT_SKUS => '9830, ABC']);
        self::assertSame(['9830', 'ABC'], $this->freshSkus()->skusOf($ruleId));

        $this->saveRule($ruleId, ['name' => 'Gift rule renamed']);
        $afterSaveWithoutSkus = $this->freshSkus();
        self::assertSame(['9830', 'ABC'], $afterSaveWithoutSkus->skusOf($ruleId));

        $this->saveRule($ruleId, [self::GIFT_SKUS => '']);
        $afterSaveWithEmptySkus = $this->freshSkus();
        self::assertSame([], $afterSaveWithEmptySkus->skusOf($ruleId));
    }

    /**
     * Save a gift rule, a new one or a saved one loaded afresh, with the given data on top, and get its id
     *
     * @param int|null $ruleId Id of the saved rule to load, or null for a new rule
     * @param array<string, mixed> $data Data set on the rule before it is saved
     * @return int
     */
    private function saveRule(?int $ruleId, array $data): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $resource = $this->object(RuleResource::class, $objectManager->get(RuleResource::class));
        $rule = $this->object(Rule::class, $objectManager->create(Rule::class));
        if ($ruleId === null) {
            $websiteId = $this->object(StoreManagerInterface::class, $objectManager->get(StoreManagerInterface::class))
                ->getWebsite()
                ->getId();
            $rule->setData([
                'name' => 'Gift rule',
                'is_active' => 1,
                'website_ids' => [$websiteId],
                'customer_group_ids' => [0, 1, 2, 3],
                'coupon_type' => Rule::COUPON_TYPE_NO_COUPON,
                'simple_action' => GiftRuleActionInterface::CODE,
                'discount_amount' => 1,
                'discount_step' => 70,
                'stop_rules_processing' => 0,
            ]);
        } else {
            $resource->load($rule, $ruleId);
        }
        $rule->addData($data);
        $resource->save($rule);
        $savedId = $rule->getId();
        self::assertIsNumeric($savedId);

        return (int)$savedId;
    }

    /**
     * Create a gift SKUs service that has read nothing yet, so its answers come from the database
     *
     * @return GiftRuleSkusInterface
     */
    private function freshSkus(): GiftRuleSkusInterface
    {
        return $this->object(
            GiftRuleSkusInterface::class,
            Bootstrap::getObjectManager()->create(GiftRuleSkusInterface::class)
        );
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
