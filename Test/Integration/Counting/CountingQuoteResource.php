<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Integration\Counting;

use Magento\Framework\Model\AbstractModel;
use Magento\Quote\Model\ResourceModel\Quote;

/**
 * The platform's cart resource model, counting the carts it saves
 */
class CountingQuoteResource extends Quote
{
    /**
     * @var int Saves run
     */
    public int $saves = 0;

    /**
     * Count the save, then save the cart
     *
     * @param AbstractModel $object Cart
     * @return $this
     */
    public function save(AbstractModel $object)
    {
        ++$this->saves;
        parent::save($object);

        return $this;
    }
}
