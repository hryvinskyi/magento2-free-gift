<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use Hryvinskyi\FreeGift\Domain\DesiredGiftFactoryInterface;
use Hryvinskyi\FreeGift\Domain\GiftLineFactoryInterface;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlanner;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The domain's factories, as the container builds them, hand every value to the class they create: a plan built from
 * gifts and lines that came out of them adds, changes and removes the right lines
 */
class DomainFactoriesTest extends TestCase
{
    /**
     * @return void
     */
    public function testValuesFromTheContainerFactoriesCarryEveryArgumentIntoThePlan(): void
    {
        $gifts = $this->service(DesiredGiftFactoryInterface::class);
        $lines = $this->service(GiftLineFactoryInterface::class);

        $plan = $this->service(ReconciliationPlanner::class)->plan(
            [$gifts->create(7, 'G', 2), $gifts->create(8, 'H', 1)],
            [$lines->create(5, 7, 'G', 1), $lines->create(6, 9, 'K', 1)],
            []
        );

        self::assertSame(
            [[[8, 'H', 1]], [5 => 2], [6]],
            [
                array_map(
                    static fn (DesiredGift $gift): array => [$gift->ruleId(), $gift->sku(), $gift->qty()],
                    $plan->additions()
                ),
                $plan->qtyChanges(),
                $plan->removals(),
            ]
        );
    }

    /**
     * Get a service from the container, typed as the class or interface it was asked for
     *
     * @template T of object
     * @param class-string<T> $type Class or interface name
     * @return T
     */
    private function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        if (!$service instanceof $type) {
            throw new \LogicException(sprintf('The container gave an object that is not a %s.', $type));
        }

        return $service;
    }
}
