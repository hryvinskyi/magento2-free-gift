<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

/**
 * Reads the gift SKUs an admin entered for a cart price rule
 */
interface GiftSkuListInterface
{
    /**
     * Read the gift SKUs from the entered value, in the order they were entered
     *
     * A text holds one SKU per comma or per line, with spaces around each ignored; a list holds one SKU per text
     * element. An empty text, and a value that is neither text nor a list, hold no SKU.
     *
     * @param mixed $value Value entered for the rule's gift SKUs
     * @return list<string>
     */
    public function parse(mixed $value): array;
}
