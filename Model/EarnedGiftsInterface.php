<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use Magento\Quote\Model\Quote\Address;

/**
 * The amount a cart address spent towards each of its gift rules, and the gifts that earns it
 */
interface EarnedGiftsInterface
{
    /**
     * Work out the spent amounts and the earned gifts of an address whose totals were collected
     *
     * The spent amount is kept only for a gift rule that the rule engine applied to a line of the address, and only
     * such a rule gives gifts. An earned rule gives every one of its gift SKUs.
     *
     * @param Address $address Cart address whose totals were collected
     * @return array{spent: array<int, int>, desired: list<DesiredGift>} Spent amount in minor units per gift rule id,
     *     and the gifts earned
     */
    public function forAddress(Address $address): array;
}
