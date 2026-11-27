<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * The changes that bring a cart's gift lines in line with the gifts it earns: gifts to add, lines whose quantity
 * changes, and lines to remove
 *
 * Built only through {@see ReconciliationPlanFactoryInterface}.
 */
class ReconciliationPlan
{
    /**
     * @param list<DesiredGift> $additions Gifts to add as new lines
     * @param array<int, int> $qtyChanges New quantity per cart line id
     * @param list<int> $removals Ids of the cart lines to remove
     */
    public function __construct(
        private readonly array $additions,
        private readonly array $qtyChanges,
        private readonly array $removals
    ) {
    }

    /**
     * Get the gifts to add as new lines
     *
     * @return list<DesiredGift>
     */
    public function additions(): array
    {
        return $this->additions;
    }

    /**
     * Get the new quantity of each cart line whose quantity changes
     *
     * @return array<int, int> Quantity per cart line id
     */
    public function qtyChanges(): array
    {
        return $this->qtyChanges;
    }

    /**
     * Get the ids of the cart lines to remove
     *
     * @return list<int>
     */
    public function removals(): array
    {
        return $this->removals;
    }

    /**
     * Whether the cart's gift lines already match what it earns
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return $this->additions === [] && $this->qtyChanges === [] && $this->removals === [];
    }
}
