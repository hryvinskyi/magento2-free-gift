<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Quote\Api\Data\CartInterface;

/**
 * Tells, for the rest of the request, what the gift reconciliation is doing right now
 *
 * Each state holds only while the work handed to it runs, and is left even when that work throws:
 * - a cart is being reconciled, so a totals collection it starts does not reconcile it again;
 * - the reconciliation is removing gift lines, so a removal is not taken for the shopper's own;
 * - the cart repository is saving a cart, so a change found during its totals collection is saved by that save.
 */
interface ReconciliationGuardInterface
{
    /**
     * Run work while the cart counts as being reconciled
     *
     * @template T
     * @param CartInterface $quote Cart
     * @param \Closure(): T $work Work to run
     * @return T What the work returned
     */
    public function reconciling(CartInterface $quote, \Closure $work): mixed;

    /**
     * Check whether the cart is being reconciled
     *
     * @param CartInterface $quote Cart
     * @return bool
     */
    public function isReconciling(CartInterface $quote): bool;

    /**
     * Run work while gift lines are being removed by the reconciliation
     *
     * @template T
     * @param \Closure(): T $work Work to run
     * @return T What the work returned
     */
    public function removingLines(\Closure $work): mixed;

    /**
     * Check whether the reconciliation is removing gift lines
     *
     * @return bool
     */
    public function isRemovingLines(): bool;

    /**
     * Run work while the cart repository saves a cart
     *
     * @template T
     * @param \Closure(): T $work Work to run
     * @return T What the work returned
     */
    public function repositorySaving(\Closure $work): mixed;

    /**
     * Check whether the cart repository is saving a cart
     *
     * @return bool
     */
    public function isRepositorySaving(): bool;
}
