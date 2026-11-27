<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * A gift line the cart holds now: which line it is, the gift rule that added it, its product and its quantity
 *
 * Built only through {@see GiftLineFactoryInterface}.
 */
class GiftLine
{
    /**
     * @param int $lineId Cart line id; a negative id names a line that is not saved yet
     * @param int $ruleId Id of the gift rule that added the line, above zero
     * @param string $sku SKU of the gift product, not empty
     * @param int $qty Quantity of the line, zero or more
     * @throws \InvalidArgumentException When the rule id, the SKU or the quantity is not valid
     */
    public function __construct(
        private readonly int $lineId,
        private readonly int $ruleId,
        private readonly string $sku,
        private readonly int $qty
    ) {
        if ($ruleId <= 0) {
            throw new \InvalidArgumentException('A gift line belongs to a gift rule with an id above zero.');
        }
        if ($sku === '') {
            throw new \InvalidArgumentException('A gift line names the SKU of its product.');
        }
        if ($qty < 0) {
            throw new \InvalidArgumentException('A gift line holds no negative quantity.');
        }
    }

    /**
     * Get the cart line id; negative for a line that is not saved yet
     *
     * @return int
     */
    public function lineId(): int
    {
        return $this->lineId;
    }

    /**
     * Get the id of the gift rule that added the line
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
     * Get the quantity of the line
     *
     * @return int
     */
    public function qty(): int
    {
        return $this->qty;
    }
}
