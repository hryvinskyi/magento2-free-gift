<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Quote\Api\Data\CartInterface;

/**
 * Keeps the states of the gift reconciliation in memory for one request
 *
 * A cart is known by its object, not its id: a cart not saved yet has no id, and two objects of one cart are
 * collected apart. Nested work of one kind is counted, so the inner run ending does not end the outer one.
 */
class ReconciliationGuard implements ReconciliationGuardInterface, ResetAfterRequestInterface
{
    /**
     * @var array<int, int> Nested reconciliations per cart object id
     */
    private array $reconciling = [];

    /**
     * @var int Nested removals of gift lines running
     */
    private int $removals = 0;

    /**
     * @var int Nested cart repository saves running
     */
    private int $repositorySaves = 0;

    /**
     * @inheritDoc
     */
    public function reconciling(CartInterface $quote, \Closure $work): mixed
    {
        $key = spl_object_id($quote);
        $this->reconciling[$key] = ($this->reconciling[$key] ?? 0) + 1;
        try {
            return $work();
        } finally {
            if (--$this->reconciling[$key] <= 0) {
                unset($this->reconciling[$key]);
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function isReconciling(CartInterface $quote): bool
    {
        return isset($this->reconciling[spl_object_id($quote)]);
    }

    /**
     * @inheritDoc
     */
    public function removingLines(\Closure $work): mixed
    {
        ++$this->removals;
        try {
            return $work();
        } finally {
            --$this->removals;
        }
    }

    /**
     * @inheritDoc
     */
    public function isRemovingLines(): bool
    {
        return $this->removals > 0;
    }

    /**
     * @inheritDoc
     */
    public function repositorySaving(\Closure $work): mixed
    {
        ++$this->repositorySaves;
        try {
            return $work();
        } finally {
            --$this->repositorySaves;
        }
    }

    /**
     * @inheritDoc
     */
    public function isRepositorySaving(): bool
    {
        return $this->repositorySaves > 0;
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->reconciling = [];
        $this->removals = 0;
        $this->repositorySaves = 0;
    }
}
