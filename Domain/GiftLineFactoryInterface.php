<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * Creates the gift lines a cart holds
 */
interface GiftLineFactoryInterface
{
    /**
     * Create a gift line
     *
     * @param int $lineId Cart line id; a negative id names a line that is not saved yet
     * @param int $ruleId Id of the gift rule that added the line, above zero
     * @param string $sku SKU of the gift product, not empty
     * @param int $qty Quantity of the line, zero or more
     * @return GiftLine
     * @throws \InvalidArgumentException When the rule id, the SKU or the quantity is not valid
     */
    public function create(int $lineId, int $ruleId, string $sku, int $qty): GiftLine;
}
