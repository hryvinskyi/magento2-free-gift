<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration\Counting;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\TotalsCollector;

/**
 * The platform's totals collector, counting the collections it runs
 */
class CountingTotalsCollector extends TotalsCollector
{
    /**
     * @var int Collections run
     */
    public int $collections = 0;

    /**
     * Count the collection, then run it
     *
     * @param Quote $quote Cart
     * @return Total
     */
    public function collect(Quote $quote)
    {
        ++$this->collections;

        return parent::collect($quote);
    }
}
