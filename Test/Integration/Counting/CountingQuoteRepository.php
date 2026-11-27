<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration\Counting;

use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\QuoteRepository;

/**
 * The platform's cart repository, counting the carts it saves
 */
class CountingQuoteRepository extends QuoteRepository
{
    /**
     * @var int Saves run
     */
    public int $saves = 0;

    /**
     * Count the save, then save the cart
     *
     * @param CartInterface $quote Cart
     * @return void
     */
    public function save(CartInterface $quote)
    {
        ++$this->saves;

        parent::save($quote);
    }
}
