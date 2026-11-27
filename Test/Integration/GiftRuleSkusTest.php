<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\SalesRule\Model\Rule;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The gift SKUs of cart price rules on the real schema: they are stored and read back in their saved order, cleaned of
 * blanks and repeats, replaced as a whole, read for several rules at once, refused for a rule that does not exist,
 * and they leave with their rule
 */
#[DbIsolation(true)]
class GiftRuleSkusTest extends TestCase
{
    /**
     * @return void
     */
    public function testSkusAreStoredTrimmedWithoutBlanksOrRepeatsAndAnEmptyListRemovesThemAll(): void
    {
        $ruleId = $this->savedRuleId();
        $skus = $this->service();

        $skus->replace($ruleId, [' 9830', 'ABC', '9830', '', 'abc']);
        self::assertSame(['9830', 'ABC'], $this->freshInstance()->skusOf($ruleId));
        self::assertSame(['9830', 'ABC'], $skus->skusOf($ruleId));

        $skus->replace($ruleId, []);
        self::assertSame([], $skus->skusOf($ruleId));
    }

    /**
     * @return void
     */
    public function testSeveralRulesAreReadAtOnceEachInItsSavedOrderAndARuleWithoutGiftsAsAnEmptyList(): void
    {
        $withGifts = $this->savedRuleId();
        $withoutGifts = $this->savedRuleId();
        $this->service()->replace($withGifts, ['ZED', 'ABC']);

        self::assertSame(
            [$withGifts => ['ZED', 'ABC'], $withoutGifts => []],
            $this->freshInstance()->skusOfRules([$withGifts, $withoutGifts])
        );
    }

    /**
     * @return void
     */
    public function testSkusOfARuleThatDoesNotExistAreRefused(): void
    {
        $missingRuleId = $this->savedRuleId();
        $this->deleteRule($missingRuleId);

        $this->expectException(CouldNotSaveException::class);

        $this->service()->replace($missingRuleId, ['9830']);
    }

    /**
     * @return void
     */
    public function testDeletingTheRuleDeletesItsSkus(): void
    {
        $ruleId = $this->savedRuleId();
        $this->service()->replace($ruleId, ['9830']);
        self::assertSame(['9830'], $this->freshInstance()->skusOf($ruleId));

        $this->deleteRule($ruleId);

        self::assertSame([], $this->freshInstance()->skusOf($ruleId));
    }

    /**
     * Save a cart price rule without a coupon for every customer group of the default website and get its id
     *
     * @return int
     */
    private function savedRuleId(): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $websiteId = $this->object(StoreManagerInterface::class, $objectManager->get(StoreManagerInterface::class))
            ->getWebsite()
            ->getId();
        $rule = $this->object(Rule::class, $objectManager->create(Rule::class));
        $rule->setData([
            'name' => 'Gift SKUs rule',
            'is_active' => 1,
            'website_ids' => [$websiteId],
            'customer_group_ids' => [0, 1, 2, 3],
            'coupon_type' => Rule::COUPON_TYPE_NO_COUPON,
            'simple_action' => Rule::BY_PERCENT_ACTION,
            'discount_amount' => 0,
            'stop_rules_processing' => 0,
        ]);
        $this->object(RuleResource::class, $objectManager->get(RuleResource::class))->save($rule);
        $ruleId = $rule->getId();
        self::assertIsNumeric($ruleId);

        return (int)$ruleId;
    }

    /**
     * Delete a saved cart price rule
     *
     * @param int $ruleId Rule id
     * @return void
     */
    private function deleteRule(int $ruleId): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $resource = $this->object(RuleResource::class, $objectManager->get(RuleResource::class));
        $rule = $this->object(Rule::class, $objectManager->create(Rule::class));
        $resource->load($rule, $ruleId);
        $resource->delete($rule);
    }

    /**
     * Get the shared gift SKUs service of the real container
     *
     * @return GiftRuleSkusInterface
     */
    private function service(): GiftRuleSkusInterface
    {
        return $this->object(
            GiftRuleSkusInterface::class,
            Bootstrap::getObjectManager()->get(GiftRuleSkusInterface::class)
        );
    }

    /**
     * Create a gift SKUs service that has read nothing yet, so its answers come from the database
     *
     * @return GiftRuleSkusInterface
     */
    private function freshInstance(): GiftRuleSkusInterface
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
