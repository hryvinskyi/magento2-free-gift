<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Plugin;

use Hryvinskyi\FreeGift\Model\ReconciliationGuardInterface;
use Hryvinskyi\FreeGift\Model\TotalsReconciliationInterface;
use Magento\Quote\Model\Quote;

/**
 * Keeps a cart's gift lines at no charge before its totals collection, and reconciles them once it has finished
 *
 * The cart's own collection copies the collected totals onto the cart and marks them collected only after the totals
 * collector returns, so the reconciliation runs after the whole call. A call that collects nothing (the totals were
 * already collected) and a call made by the reconciliation itself pass through untouched.
 */
class ReconcileGiftsOnCollectTotals
{
    /**
     * @param ReconciliationGuardInterface $guard Knows whether the cart is being reconciled
     * @param TotalsReconciliationInterface $totalsReconciliation Reconciles the cart after its collection
     */
    public function __construct(
        private readonly ReconciliationGuardInterface $guard,
        private readonly TotalsReconciliationInterface $totalsReconciliation
    ) {
    }

    /**
     * Keep the gift lines free, collect the totals, then reconcile the gift lines, when this call collects them
     *
     * @param Quote $subject Cart
     * @param callable(): mixed $proceed The cart's own collection
     * @return mixed What the cart's own collection returned
     */
    public function aroundCollectTotals(Quote $subject, callable $proceed): mixed
    {
        if ($subject->getData('totals_collected_flag') || $this->guard->isReconciling($subject)) {
            return $proceed();
        }

        $this->totalsReconciliation->beforeCollect($subject);
        $result = $proceed();
        $this->totalsReconciliation->afterCollect($subject);

        return $result;
    }
}
