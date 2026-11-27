<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * A gift the cart earns: the gift rule that gives it, its product and how many pieces
 *
 * Built only through {@see DesiredGiftFactoryInterface}.
 */
class DesiredGift
{
    /**
     * @param int $ruleId Id of the gift rule that gives the gift, above zero
     * @param string $sku SKU of the gift product, not empty
     * @param int $qty Pieces earned, at least one
     * @throws \InvalidArgumentException When the rule id, the SKU or the quantity is not valid
     */
    public function __construct(
        private readonly int $ruleId,
        private readonly string $sku,
        private readonly int $qty
    ) {
        if ($ruleId <= 0) {
            throw new \InvalidArgumentException('An earned gift comes from a gift rule with an id above zero.');
        }
        if ($sku === '') {
            throw new \InvalidArgumentException('An earned gift names the SKU of its product.');
        }
        if ($qty < 1) {
            throw new \InvalidArgumentException('An earned gift is at least one piece.');
        }
    }

    /**
     * Get the id of the gift rule that gives the gift
     *
     * @return int
     */
    public function ruleId(): int
    {
        return $this->ruleId;
    }

    /**
     * Get the SKU of the gift product
     *
     * @return string
     */
    public function sku(): string
    {
        return $this->sku;
    }

    /**
     * Get the pieces earned
     *
     * @return int
     */
    public function qty(): int
    {
        return $this->qty;
    }
}
