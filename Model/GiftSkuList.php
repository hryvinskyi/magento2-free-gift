<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

/**
 * Reads the gift SKUs an admin entered for a cart price rule, from a text or from a list
 */
class GiftSkuList implements GiftSkuListInterface
{
    /**
     * @inheritDoc
     */
    public function parse(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value, is_string(...)));
        }
        if (!is_string($value)) {
            return [];
        }

        $skus = preg_split('/[,\r\n]+/', $value);

        return array_values(array_filter(
            array_map(trim(...), $skus === false ? [] : $skus),
            static fn (string $sku): bool => $sku !== ''
        ));
    }
}
