<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model\Domain;

use Hryvinskyi\FreeGift\Domain\ReconciliationPlan;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlanFactory;
use Hryvinskyi\FreeGift\Domain\ReconciliationPlanFactoryInterface;

/**
 * The typed reconciliation plan factory, delegating to the factory Magento generates for the class
 */
class ReconciliationPlanFactoryAdapter implements ReconciliationPlanFactoryInterface
{
    /**
     * @param ReconciliationPlanFactory $generated Factory Magento generates for reconciliation plans
     */
    public function __construct(
        private readonly ReconciliationPlanFactory $generated
    ) {
    }

    /**
     * @inheritDoc
     */
    public function create(array $additions, array $qtyChanges, array $removals): ReconciliationPlan
    {
        return $this->generated->create([
            'additions' => $additions,
            'qtyChanges' => $qtyChanges,
            'removals' => $removals,
        ]);
    }
}
