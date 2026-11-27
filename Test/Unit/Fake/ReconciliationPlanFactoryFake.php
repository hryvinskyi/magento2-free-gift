<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Fake;

use Hryvinskyi\FreeGift\Domain\ReconciliationPlan;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlanFactoryInterface;

/**
 * Creates reconciliation plans the way the generated factory does
 */
class ReconciliationPlanFactoryFake implements ReconciliationPlanFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(array $additions, array $qtyChanges, array $removals): ReconciliationPlan
    {
        return new ReconciliationPlan($additions, $qtyChanges, $removals);
    }
}
