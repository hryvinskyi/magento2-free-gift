<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Plugin;

use Hryvinskyi\FreeGift\Model\ReconciliationGuardInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\QuoteRepository\SaveHandler;

/**
 * Marks the time the cart repository saves a cart
 *
 * The repository's save collects the cart's totals and stores the cart right after, so a gift change found during
 * that collection is stored by the same save.
 */
class MarkQuoteRepositorySave
{
    /**
     * @param ReconciliationGuardInterface $guard Holds the mark
     */
    public function __construct(
        private readonly ReconciliationGuardInterface $guard
    ) {
    }

    /**
     * Save the cart with the mark up
     *
     * @param SaveHandler $subject Cart repository's save
     * @param callable(CartInterface): mixed $proceed The save itself
     * @param CartInterface $quote Cart to save
     * @return mixed What the save returned
     */
    public function aroundSave(SaveHandler $subject, callable $proceed, CartInterface $quote): mixed
    {
        return $this->guard->repositorySaving(static fn (): mixed => $proceed($quote));
    }
}
