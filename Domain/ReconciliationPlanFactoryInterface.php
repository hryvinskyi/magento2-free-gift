<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * Creates reconciliation plans
 */
interface ReconciliationPlanFactoryInterface
{
    /**
     * Create a plan from the changes it holds
     *
     * @param list<DesiredGift> $additions Gifts to add as new lines
     * @param array<int, int> $qtyChanges New quantity per cart line id
     * @param list<int> $removals Ids of the cart lines to remove
     * @return ReconciliationPlan
     */
    public function create(array $additions, array $qtyChanges, array $removals): ReconciliationPlan;
}
