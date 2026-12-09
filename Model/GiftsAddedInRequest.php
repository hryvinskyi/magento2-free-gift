<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Model;

use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * Holds the gifts given in this request in memory, by cart id
 *
 * A gift is one rule and one SKU; SKUs are compared without regard to letter case, as the catalog compares them.
 */
class GiftsAddedInRequest implements GiftsAddedInRequestInterface, ResetAfterRequestInterface
{
    /**
     * @var array<string, true> Gifts given, keyed by cart, rule and SKU
     */
    private array $given = [];

    /**
     * @inheritDoc
     */
    public function remember(int $cartId, int $ruleId, string $sku): void
    {
        $this->given[$this->key($cartId, $ruleId, $sku)] = true;
    }

    /**
     * @inheritDoc
     */
    public function has(int $cartId, int $ruleId, string $sku): bool
    {
        return isset($this->given[$this->key($cartId, $ruleId, $sku)]);
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->given = [];
    }

    /**
     * Key that names one gift of one cart: the cart, the rule and the SKU in any letter case
     *
     * @param int $cartId Cart id
     * @param int $ruleId Gift rule id
     * @param string $sku Gift SKU
     * @return string
     */
    private function key(int $cartId, int $ruleId, string $sku): string
    {
        return $cartId . "\n" . $ruleId . "\n" . mb_strtolower($sku);
    }
}
