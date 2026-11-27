<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Domain;

/**
 * Creates the gifts a cart earns
 */
interface DesiredGiftFactoryInterface
{
    /**
     * Create an earned gift
     *
     * @param int $ruleId Id of the gift rule that gives the gift, above zero
     * @param string $sku SKU of the gift product, not empty
     * @param int $qty Pieces earned, at least one
     * @return DesiredGift
     * @throws \InvalidArgumentException When the rule id, the SKU or the quantity is not valid
     */
    public function create(int $ruleId, string $sku, int $qty): DesiredGift;
}
